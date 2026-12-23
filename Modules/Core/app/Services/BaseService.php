<?php

namespace Modules\Core\Services;

use BackedEnum;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Contracts\HasTransitions;
use Modules\Core\Contracts\RepositoryInterface;
use Modules\Core\DTO\BaseDTO;
use Modules\Core\Exceptions\BusinessException;

/** Business rules live in subclasses, in the hooks. Every write runs in one transaction. */
abstract class BaseService
{
    public function __construct(protected RepositoryInterface $repository) {}

    public function list(Request $request): LengthAwarePaginator
    {
        return $this->repository->paginateByRequest($request);
    }

    public function find(string $id): Model
    {
        return $this->repository->findOrFail($id);
    }

    public function options(): Collection
    {
        return $this->repository->options();
    }

    public function create(BaseDTO|array $data): Model
    {
        return $this->transaction(function () use ($data) {
            $data = $this->beforeCreate($this->input($data));
            $record = $this->repository->create($data);
            $this->afterCreate($record, $data);

            return $record;
        });
    }

    public function update(string $id, BaseDTO|array $data): Model
    {
        return $this->transaction(function () use ($id, $data) {
            $record = $this->repository->lockOrFail($id);
            $data = $this->beforeUpdate($record, $this->input($data));
            $record = $this->repository->update($record, $data);
            $this->afterUpdate($record, $data);

            return $record;
        });
    }

    public function delete(string $id): void
    {
        $this->transaction(function () use ($id) {
            $record = $this->repository->lockOrFail($id);
            $this->beforeDelete($record);
            $this->repository->delete($record);
            $this->afterDelete($record);
        });
    }

    /** All or nothing. @param list<string> $ids */
    public function deleteMany(array $ids): int
    {
        return $this->transaction(function () use ($ids) {
            foreach ($ids as $id) {
                $this->delete($id);
            }

            return count($ids);
        });
    }

    public function restore(string $id): Model
    {
        return $this->transaction(fn () => $this->repository->restore($id));
    }

    /** Moves a record along its allowed status path, with the row locked. */
    public function transition(string $id, BackedEnum&HasTransitions $to, string $column = 'status', array $extra = []): Model
    {
        return $this->transaction(function () use ($id, $to, $column, $extra) {
            $record = $this->repository->lockOrFail($id);
            $from = $record->getAttribute($column);
            $from = $from instanceof BackedEnum ? $from : $to::from($from);

            if (! in_array($to, $from->transitions(), true)) {
                throw new BusinessException(__('core.errors.invalid_transition', ['from' => $from->value, 'to' => $to->value]));
            }

            return $this->repository->update($record, [...$extra, $column => $to->value]);
        });
    }

    // Hooks: override what you need.
    protected function beforeCreate(array $data): array
    {
        return $data;
    }

    protected function afterCreate(Model $record, array $data): void {}

    protected function beforeUpdate(Model $record, array $data): array
    {
        return $data;
    }

    protected function afterUpdate(Model $record, array $data): void {}

    protected function beforeDelete(Model $record): void {}

    protected function afterDelete(Model $record): void {}

    protected function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    private function input(BaseDTO|array $data): array
    {
        return $data instanceof BaseDTO ? $data->toArray() : $data;
    }
}
