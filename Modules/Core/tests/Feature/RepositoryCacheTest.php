<?php

namespace Modules\Core\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Organization\Models\Department;
use Modules\Organization\Repositories\DepartmentRepository;
use RuntimeException;
use Tests\TestCase;

/** DatabaseMigrations, not RefreshDatabase: reads inside a transaction are never cached. */
class RepositoryCacheTest extends TestCase
{
    use DatabaseMigrations;

    private DepartmentRepository $repo;

    private int $selects = 0;

    protected function setUp(): void
    {
        parent::setUp();
        // The database store serialises for real and honours serializable_classes = false.
        config(['cache.default' => 'database', 'cache.serializable_classes' => false]);
        $this->repo = $this->app->make(DepartmentRepository::class);

        $parent = $this->repo->create(['code' => 'HR', 'name' => 'HR', 'status' => 'active']);
        $this->repo->create(['code' => 'PAY', 'name' => 'Payroll', 'status' => 'active', 'parent_id' => $parent->id]);

        DB::listen(function ($query) {
            $this->selects += (int) (bool) preg_match('/^select .* from "departments"/i', $query->sql);
        });
    }

    private function names(): array
    {
        return $this->repo->all()->pluck('name')->all();
    }

    public function test_a_second_read_is_served_from_cache_with_models_and_relations_intact(): void
    {
        $this->repo->with('parent')->all();
        $this->selects = 0;

        $rows = $this->repo->with('parent')->all();

        $this->assertSame(0, $this->selects);
        $this->assertInstanceOf(Department::class, $rows[1]);
        $this->assertSame('HR', $rows[1]->parent->name);
        $this->assertSame('active', $rows[1]->status->value);
        $this->assertTrue($rows[1]->exists);
        $this->assertFalse($rows[1]->isDirty());
    }

    public function test_query_builder_and_mass_writes_invalidate_without_a_manual_flush(): void
    {
        $this->assertSame(['HR', 'Payroll'], $this->names());

        DB::table('departments')->where('code', 'HR')->update(['name' => 'People']);
        $this->assertSame(['Payroll', 'People'], $this->names());

        Department::query()->where('code', 'PAY')->update(['name' => 'Accounts']);
        $this->assertSame(['Accounts', 'People'], $this->names());

        $this->repo->updateWhere(['code' => 'PAY'], ['name' => 'Wages']);
        $this->assertSame(['People', 'Wages'], $this->names());
    }

    public function test_each_query_depends_only_on_the_tables_it_reads(): void
    {
        $this->repo->all();
        DB::table('settings')->insert(['id' => (string) Str::uuid7(), 'key' => 'x', 'value' => '1']);
        $this->selects = 0;

        $this->repo->all();

        $this->assertSame(0, $this->selects);
    }

    public function test_different_constraints_on_one_relation_never_share_a_cache_entry(): void
    {
        $load = fn (string $code) => $this->repo
            ->with(['parent' => fn ($q) => $q->where('code', $code)])
            ->findBy('code', 'PAY')->parent?->code;

        $this->assertSame('HR', $load('HR'));
        $this->assertNull($load('NOPE'));
    }

    public function test_column_limited_eager_loads_are_cached_separately(): void
    {
        $this->assertNotNull($this->repo->with('parent')->findBy('code', 'PAY')->parent->name);
        $this->assertArrayNotHasKey('name', $this->repo->with('parent:id,code')->findBy('code', 'PAY')->parent->getAttributes());
    }

    public function test_uncommitted_rows_are_never_cached(): void
    {
        try {
            DB::transaction(function () {
                DB::table('departments')->where('code', 'HR')->update(['name' => 'Rolled back']);
                $this->assertContains('Rolled back', $this->names());
                throw new RuntimeException('undo');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(['HR', 'Payroll'], $this->names());
    }

    public function test_fluent_modifiers_do_not_leak_state(): void
    {
        $this->repo->with('parent');

        $this->assertFalse($this->repo->findBy('code', 'PAY')->relationLoaded('parent'));
    }
}
