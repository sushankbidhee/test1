<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use LogicException;
use Modules\Core\DTO\BaseDTO;

/** One request class per model, for both store and update. */
abstract class BaseRequest extends FormRequest
{
    /** Resource name in the module's config/permissions.php, e.g. "departments". */
    protected string $permission = '';

    /** @var class-string<BaseDTO>|null */
    protected ?string $dto = null;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can($this->permission.($this->isUpdate() ? '.update' : '.create'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->isUpdate() ? $this->update() : $this->store();
    }

    /** @return array<string, array<mixed>> */
    abstract protected function store(): array;

    /** By default the store rules, each applied only when the field is sent. */
    protected function update(): array
    {
        return array_map(fn (array $rules) => ['sometimes', ...$rules], $this->store());
    }

    public function isUpdate(): bool
    {
        return $this->recordId() !== null;
    }

    public function recordId(): ?string
    {
        $id = $this->route('id');

        return is_string($id) ? $id : null;
    }

    /** Unique, ignoring the current record. Soft-deleted rows still count: codes are never reused. */
    protected function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->ignore($this->recordId());
    }

    public function dto(): BaseDTO
    {
        if ($this->dto === null) {
            throw new LogicException(static::class.' has no $dto.');
        }

        return $this->dto::fromArray($this->validated());
    }
}
