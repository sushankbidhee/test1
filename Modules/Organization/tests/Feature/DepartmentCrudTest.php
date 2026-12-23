<?php

namespace Modules\Organization\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Organization\Models\Department;
use Tests\TestCase;

class DepartmentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin);
    }

    private function make(string $code, array $extra = []): string
    {
        return $this->postJson('/api/departments', ['code' => $code, 'name' => "Dept $code", 'status' => 'active', ...$extra])
            ->assertCreated()->json('data.id');
    }

    public function test_create_partial_update_delete_and_restore(): void
    {
        $id = $this->make('HR', ['description' => 'People']);

        $this->patchJson("/api/departments/$id", ['name' => 'Human Resources'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Human Resources')
            ->assertJsonPath('data.description', 'People'); // untouched

        $this->deleteJson("/api/departments/$id")->assertOk();
        $this->assertSoftDeleted('departments', ['id' => $id]);
        $this->postJson("/api/departments/$id/restore")->assertOk();
    }

    public function test_codes_are_unique_even_after_deletion(): void
    {
        $id = $this->make('HR');
        $this->deleteJson("/api/departments/$id")->assertOk();

        $this->postJson('/api/departments', ['code' => 'HR', 'name' => 'x', 'status' => 'active'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_cycles_and_deleting_a_parent_in_use_are_refused(): void
    {
        $parent = $this->make('A');
        $child = $this->make('B', ['parent_id' => $parent]);

        $this->patchJson("/api/departments/$parent", ['parent_id' => $child])->assertUnprocessable();
        $this->deleteJson("/api/departments/$parent")->assertUnprocessable()->assertJsonPath('success', false);
        $this->assertNotSoftDeleted('departments', ['id' => $parent]);
    }

    public function test_bulk_delete_is_all_or_nothing(): void
    {
        $parent = $this->make('A');
        $this->make('B', ['parent_id' => $parent]);
        $free = $this->make('C');

        $this->deleteJson('/api/departments', ['ids' => [$free, $parent]])->assertUnprocessable();
        $this->assertNotSoftDeleted('departments', ['id' => $free]);
    }

    public function test_search_filter_sort_and_pagination(): void
    {
        $hr = $this->make('HR', ['name' => 'Human Resources']);
        $this->make('IT', ['name' => 'Technology', 'status' => 'inactive']);
        $this->make('PAY', ['name' => 'Payroll 100%', 'parent_id' => $hr]);

        $codes = fn (string $query) => collect($this->getJson("/api/departments?$query")->assertOk()->json('data'))->pluck('code')->all();

        $this->assertSame(['HR', 'PAY'], $codes('search=human&sort=code'));            // own name or parent name
        $this->assertSame(['IT'], $codes('search=code:IT'));
        $this->assertSame(['PAY'], $codes('search=%25'));                              // % is literal
        $this->assertSame([], $codes('search=human&filter[status]=inactive'));         // OR stays inside its group
        $this->assertSame(['IT'], $codes('filter[status]=inactive'));
        $this->assertSame(['PAY', 'IT', 'HR'], $codes('sort=-code'));
        $this->assertCount(3, $codes('sort=password&filter[deleted_at]=x&include=secrets')); // ignored, not an error

        $this->getJson('/api/departments?per_page=2&include=parent')
            ->assertJsonPath('meta.total', 3)->assertJsonCount(2, 'data');
    }

    public function test_pages_render(): void
    {
        $this->withoutVite();
        $id = Department::query()->create(['code' => 'X', 'name' => 'X', 'status' => 'active'])->id;

        foreach (['/departments', '/departments/create', "/departments/$id/edit", '/settings/branding', '/dashboard'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
