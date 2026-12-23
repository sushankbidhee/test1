<?php

namespace Modules\Core\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use Modules\Core\Contracts\WriteGuard;
use Modules\Core\Events\RepositoryBulkWritten;
use Modules\Core\Exceptions\BusinessException;
use Modules\Core\Services\SequenceService;
use Modules\Core\Services\ThemeService;
use Modules\Core\Support\WriteGuards;
use Modules\Organization\Repositories\DepartmentRepository;
use Tests\TestCase;

class FrozenRecordGuard implements WriteGuard
{
    public function check(string $operation, Model $record): void
    {
        if (str_starts_with((string) ($record->getOriginal('code') ?? $record->getAttribute('code')), 'FROZEN')) {
            throw new BusinessException('frozen');
        }
    }
}

class RepositoryWriteTest extends TestCase
{
    use RefreshDatabase;

    private DepartmentRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = $this->app->make(DepartmentRepository::class);
    }

    private function row(string $code, string $name = 'n'): array
    {
        return ['code' => $code, 'name' => $name, 'status' => 'active'];
    }

    public function test_bulk_writes_assign_uuids_and_raise_an_event_with_old_and_new_values(): void
    {
        Event::fake([RepositoryBulkWritten::class]);

        $this->assertSame(2, $this->repo->insertMany([$this->row('A'), $this->row('B')]));
        $this->repo->upsertMany([$this->row('A', 'renamed'), $this->row('C')], ['code'], ['name']);
        $this->repo->updateWhere(['code' => 'B'], ['status' => 'inactive']);
        $this->repo->deleteWhere(['code' => 'C']);

        $this->assertDatabaseCount('departments', 3);
        $this->assertDatabaseHas('departments', ['code' => 'A', 'name' => 'renamed']);
        $this->assertSame(36, strlen($this->repo->findBy('code', 'A')->id));
        Event::assertDispatched(RepositoryBulkWritten::class, fn ($e) => $e->operation === 'upsert' && $e->old[0]['name'] === 'n');
        Event::assertDispatched(RepositoryBulkWritten::class, 4);
    }

    public function test_upsert_sees_soft_deleted_rows_as_existing(): void
    {
        $record = $this->repo->create($this->row('GONE'));
        $this->repo->delete($record->id);
        Event::fake([RepositoryBulkWritten::class]);

        $this->repo->upsertMany([$this->row('GONE', 'new')], ['code'], ['name']);

        Event::assertDispatched(RepositoryBulkWritten::class, fn ($e) => ($e->old[0]['id'] ?? null) === $record->id && $e->new[0]['id'] === $record->id);
        $this->assertSoftDeleted('departments', ['id' => $record->id, 'name' => 'new']);
    }

    public function test_a_write_guard_blocks_every_write_path(): void
    {
        $record = $this->repo->create($this->row('FROZEN'));
        app(WriteGuards::class)->add(FrozenRecordGuard::class);

        foreach ([
            fn () => $this->repo->create($this->row('FROZEN2')),
            fn () => $this->repo->update($record->id, ['name' => 'x']),
            fn () => $this->repo->delete($record->id),
            fn () => $record->fresh()->update(['name' => 'x']),
            fn () => $this->repo->insertMany([$this->row('OK'), $this->row('FROZEN3')]),
            fn () => $this->repo->upsertMany([$this->row('FROZEN', 'x')], ['code'], ['name']),
            fn () => $this->repo->updateWhere(['code' => 'FROZEN'], ['name' => 'x']),
            fn () => $this->repo->deleteWhere(['code' => 'FROZEN']),
        ] as $i => $write) {
            try {
                $write();
                $this->fail("write path $i was not blocked");
            } catch (BusinessException) {
            }
        }

        $this->assertDatabaseCount('departments', 1);
        $this->assertDatabaseHas('departments', ['code' => 'FROZEN', 'name' => 'n', 'deleted_at' => null]);
    }

    public function test_bulk_update_without_conditions_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->repo->updateWhere([], ['name' => 'x']);
    }

    public function test_sequences_count_up_per_key(): void
    {
        $sequences = app(SequenceService::class);

        $this->assertSame([1, 2, 1], [$sequences->next('a'), $sequences->next('a'), $sequences->next('b')]);
    }

    public function test_theme_picks_a_readable_text_colour_and_rejects_css_injection(): void
    {
        $theme = app(ThemeService::class);
        $this->assertSame('#ffffff', $theme->foreground('#1f3a8a'));
        $this->assertSame('#000000', $theme->foreground('#fde047'));

        $theme->save(['light' => ['primary' => 'red;}</style><script>']]);
        $this->assertStringNotContainsString('<script>', $theme->css());
    }
}
