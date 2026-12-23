<?php

namespace Modules\Core\DTO;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Typed, immutable input. Declare snake_case input as camelCase promoted properties.
 * toArray() returns only what the caller sent, so a partial update never blanks a column.
 *
 * @implements Arrayable<string, mixed>
 */
abstract readonly class BaseDTO implements Arrayable
{
    /** @var list<string> */
    private array $provided;

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        $arguments = [];
        $provided = [];

        foreach ((new ReflectionClass(static::class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $name = $parameter->getName();
            $key = Str::snake($name);
            if (array_key_exists($key, $data)) {
                $arguments[$name] = $data[$key];
                $provided[] = $name;
            } elseif (! $parameter->isDefaultValueAvailable()) {
                $arguments[$name] = null;
            }
        }

        $dto = new static(...$arguments);
        $dto->provided = $provided;

        return $dto;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $values = get_object_vars($this);
        unset($values['provided']);
        if (isset($this->provided)) {
            $values = array_intersect_key($values, array_flip($this->provided));
        }

        $result = [];
        foreach ($values as $name => $value) {
            $result[Str::snake($name)] = $value;
        }

        return $result;
    }
}
