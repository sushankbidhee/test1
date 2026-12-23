<?php

namespace Modules\Core\Support;

/** Collects what each module contributes, so adding a module never means editing Core. */
class ModuleRegistry
{
    /** @var array<string, list<string>> */
    private array $permissions = [];

    /** @var list<array<string, mixed>> */
    private array $navigation = [];

    /** @var list<string> */
    private array $langPaths = [];

    public function add(array $permissions, array $navigation, string $langPath): void
    {
        $this->permissions = [...$this->permissions, ...$permissions];
        $this->navigation = [...$this->navigation, ...$navigation];
        $this->langPaths[] = $langPath;
    }

    /** @return list<string> every "resource.action" */
    public function abilities(): array
    {
        $abilities = [];
        foreach ($this->permissions as $resource => $actions) {
            foreach ($actions as $action) {
                $abilities[] = "$resource.$action";
            }
        }

        return $abilities;
    }

    public function navigation(): array
    {
        return collect($this->navigation)->sortBy('order')->values()->all();
    }

    /** @return array<string, string> merged JSON translations of the app and all modules */
    public function translations(string $locale): array
    {
        $lines = [];
        foreach ([lang_path(), ...$this->langPaths] as $path) {
            $file = "$path/$locale.json";
            if (is_file($file)) {
                $lines = [...$lines, ...json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)];
            }
        }

        return $lines;
    }
}
