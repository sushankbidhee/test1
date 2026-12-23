<?php

namespace Modules\Core\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;

interface RepositoryInterface
{
    public function all(): Collection;

    public function paginate(?int $perPage = null): LengthAwarePaginator;

    public function paginateByRequest(Request $request): LengthAwarePaginator;

    public function find(string $id): ?Model;

    public function findOrFail(string $id): Model;

    public function lockOrFail(string $id): Model;

    /** @param array<mixed> $conditions */
    public function findWhere(array $conditions): Collection;

    public function options(string $label = 'name', int $limit = 100): SupportCollection;

    /** @param array<string, mixed> $data */
    public function create(array $data): Model;

    /** @param array<string, mixed> $data */
    public function update(Model|string $record, array $data): Model;

    public function delete(Model|string $record): void;

    public function restore(string $id): Model;
}
