<?php

namespace Modules\Core\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

#[Signature('core:make-crud
        {module : StudlyCase module name}
        {model : StudlyCase model name}
        {fields* : name:type, type is string|text|integer|decimal|boolean|date} {--raw : Skip autoload refresh and code formatting}')]
#[Description('Generate a full CRUD (API, pages, permissions, lang, test) in a module')]
class MakeCrudCommand extends Command
{
    /** type => [column, cast, rules, php type, ts type, form type] */
    private const TYPES = [
        'string' => ["string('%s')", null, "'required', 'string', 'max:255'", 'string', 'string', 'text'],
        'text' => ["text('%s')->nullable()", null, "'nullable', 'string', 'max:5000'", 'string', 'string | null', 'textarea'],
        'integer' => ["integer('%s')", 'integer', "'required', 'integer'", 'int|string', 'number', 'number'],
        'decimal' => ["decimal('%s', 14, 2)", 'decimal:2', "'required', 'decimal:0,2'", 'string|int|float', 'string', 'number'],
        'boolean' => ["boolean('%s')->default(false)", 'boolean', "'required', 'boolean'", 'bool', 'boolean', 'checkbox'],
        'date' => ["date('%s')", 'immutable_date:Y-m-d', "'required', 'date_format:Y-m-d'", 'string', 'string', 'date'],
    ];

    /**
     * Execute the console command.
     */
    public function handle(Filesystem $files): int
    {
        $module = Str::studly($this->argument('module'));
        $model = Str::studly($this->argument('model'));
        $fields = [];

        foreach ($this->argument('fields') as $definition) {
            [$name, $type] = array_pad(explode(':', $definition, 2), 2, 'string');
            if (! preg_match('/^[a-z][a-z0-9_]*$/', $name) || ! isset(self::TYPES[$type]) || $name === 'id') {
                $this->error("Invalid field: $definition");

                return self::FAILURE;
            }
            $fields[$name] = self::TYPES[$type];
        }

        $base = base_path("Modules/$module");
        if ($files->exists("$base/app/Models/$model.php")) {
            $this->error("$module/$model already exists.");

            return self::FAILURE;
        }

        $map = $this->placeholders($module, $model, $fields);
        $write = function (string $path, string $stub) use ($files, $base, $map) {
            $files->ensureDirectoryExists(dirname("$base/$path"));
            $files->put("$base/$path", strtr($files->get(__DIR__."/../../stubs/$stub.stub"), $map));
        };

        $isNewModule = ! $files->exists("$base/module.json");
        if ($isNewModule) {
            $write('module.json', 'module.json');
            $write('composer.json', 'composer.json');
            $write("app/Providers/{$module}ServiceProvider.php", 'provider');
            $this->enable($files, $module);
        }

        $stamp = date('Y_m_d_His');
        foreach ([
            "app/Models/$model.php" => 'model',
            "database/migrations/{$stamp}_create_{$map['{{table}}']}_table.php" => 'migration',
            "app/Repositories/{$model}Repository.php" => 'repository',
            "app/Services/{$model}Service.php" => 'service',
            "app/DTO/{$model}DTO.php" => 'dto',
            "app/Http/Requests/{$model}Request.php" => 'request',
            "app/Transformers/{$model}Resource.php" => 'resource',
            "app/Http/Controllers/Api/{$model}Controller.php" => 'api-controller',
            "app/Http/Controllers/{$model}PageController.php" => 'page-controller',
            "resources/js/{$map['{{resource}}']}.tsx" => 'config.tsx',
            "resources/js/pages/{$map['{{Models}}']}/Index.tsx" => 'Index.tsx',
            "resources/js/pages/{$map['{{Models}}']}/Create.tsx" => 'Create.tsx',
            "resources/js/pages/{$map['{{Models}}']}/Edit.tsx" => 'Edit.tsx',
            "tests/Feature/{$model}AccessTest.php" => 'test',
        ] as $path => $stub) {
            $write($path, $stub);
        }

        $this->register($files, $base, $map, $fields);
        if (! $this->option('raw')) {
            $this->tidy($base, $isNewModule);
        }
        $this->info("Created $module/$model. Run: php artisan migrate && npm run build. Then add the business rules.");

        return self::SUCCESS;
    }

    /** Leaves the project bootable and passing the format check. */
    private function tidy(string $base, bool $isNewModule): void
    {
        $steps = [];
        if ($isNewModule) {
            $steps['composer dump-autoload'] = ['composer', 'dump-autoload'];
        }
        $steps['vendor/bin/pint'] = [PHP_BINARY, base_path('vendor/bin/pint'), $base];
        if (is_file(base_path('node_modules/.bin/vp'))) {
            $steps['npx vp fmt'] = [base_path('node_modules/.bin/vp'), 'fmt', $base];
        }

        foreach ($steps as $label => $command) {
            if (! Process::path(base_path())->forever()->run($command)->successful()) {
                $this->warn("Could not run `$label`. Run it yourself before continuing.");
            }
        }
    }

    private function placeholders(string $module, string $model, array $fields): array
    {
        $models = Str::plural($model);
        $lines = fn (callable $line) => implode("\n", array_map($line, array_keys($fields), $fields));
        $quoted = fn (array $names) => implode(', ', array_map(fn ($n) => "'$n'", $names));
        $texts = array_keys(array_filter($fields, fn ($f) => $f[3] === 'string' && $f[5] === 'text'));
        $casts = [];
        foreach ($fields as $name => $f) {
            if ($f[1]) {
                $casts[] = "'$name' => '{$f[1]}'";
            }
        }

        return [
            '{{Module}}' => $module,
            '{{module}}' => Str::snake($module),
            '{{Model}}' => $model,
            '{{model}}' => Str::snake($model),
            '{{Models}}' => $models,
            '{{models}}' => Str::camel($models),
            '{{table}}' => Str::snake($models),
            '{{resource}}' => Str::kebab($models),
            '{{resource_key}}' => Str::snake($models),
            '{{fillable}}' => $quoted(array_keys($fields)),
            '{{casts}}' => implode(', ', $casts),
            '{{columns}}' => $lines(fn ($n, $f) => '            $table->'.sprintf($f[0], $n).';'),
            '{{searchable}}' => implode(', ', array_map(fn ($n) => "'$n' => 'like'", $texts)),
            '{{filterable}}' => $quoted(array_keys(array_filter($fields, fn ($f) => $f[1] !== null))),
            '{{sortable}}' => $quoted([...array_keys($fields), 'created_at']),
            '{{properties}}' => $lines(fn ($n, $f) => "        public ?{$this->nullable($f[3])} \$".Str::camel($n).' = null,'),
            '{{rules}}' => $lines(fn ($n, $f) => "            '$n' => [{$f[2]}],"),
            '{{attributes}}' => $lines(fn ($n, $f) => str_starts_with((string) $f[1], 'immutable_date')
                ? "            '$n' => \$this->resource->{$n}?->format('Y-m-d'),"
                : "            '$n' => \$this->resource->$n,"),
            '{{tsType}}' => $lines(fn ($n, $f) => "    $n: {$f[4]};"),
            '{{tsColumns}}' => $lines(fn ($n, $f) => "    { key: '$n', label: '".Str::snake($module).".$n', sortable: true },"),
            '{{tsFields}}' => $lines(fn ($n, $f) => "    { name: '$n', type: '{$f[5]}', label: '".Str::snake($module).".$n'"
                .(str_starts_with($f[2], "'required'") && $f[5] !== 'checkbox' ? ', required: true' : '').' },'),
        ];
    }

    /** "?int|string" is invalid PHP; unions take "null" through the leading marker instead. */
    private function nullable(string $type): string
    {
        return str_contains($type, '|') ? explode('|', $type)[0] : $type;
    }

    /** Adds routes, permissions, navigation and translations to the module's own files. */
    private function register(Filesystem $files, string $base, array $map, array $fields): void
    {
        ['{{Module}}' => $module, '{{Model}}' => $model, '{{resource}}' => $resource, '{{module}}' => $prefix] = $map;

        $this->route($files, "$base/routes/api.php", "Modules\\$module\\Http\\Controllers\\Api\\{$model}Controller", "Route::crud('$resource', {$model}Controller::class);");
        $this->route($files, "$base/routes/web.php", "Modules\\$module\\Http\\Controllers\\{$model}PageController", "Route::pages('$resource', {$model}PageController::class);");

        $this->arrayEntry($files, "$base/config/permissions.php", "    '$resource' => ['view', 'create', 'update', 'delete'],");
        $this->arrayEntry($files, "$base/config/navigation.php", "    ['group' => '$prefix.module', 'label' => '$prefix.{$map['{{resource_key}}']}', 'href' => '/$resource', 'icon' => 'folder', 'permission' => '$resource.view', 'order' => 100],");

        $human = fn (string $v) => Str::headline($v);
        $keys = [
            'module' => $human($module),
            $map['{{model}}'] => $human($model),
            $map['{{resource_key}}'] => $human($map['{{Models}}']),
            "create_{$map['{{model}}']}" => 'Add '.Str::lower($human($model)),
            "edit_{$map['{{model}}']}" => 'Edit '.Str::lower($human($model)),
        ];
        foreach (array_keys($fields) as $name) {
            $keys[$name] = $human($name);
        }

        foreach (['en', 'ne'] as $locale) {
            $path = "$base/lang/$locale.json";
            $files->ensureDirectoryExists(dirname($path));
            $lines = $files->exists($path) ? json_decode($files->get($path), true, flags: JSON_THROW_ON_ERROR) : [];
            foreach ($keys as $key => $value) {
                $lines["$prefix.$key"] ??= $value;
            }
            $files->put($path, json_encode($lines, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        }
        $this->warn('Translate the new keys in lang/ne.json (they were filled with English).');
    }

    private function route(Filesystem $files, string $path, string $class, string $line): void
    {
        $files->ensureDirectoryExists(dirname($path));
        $code = $files->exists($path) ? $files->get($path) : "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\n";
        $code = str_replace("use Illuminate\\Support\\Facades\\Route;\n", "use Illuminate\\Support\\Facades\\Route;\nuse $class;\n", $code);
        $files->put($path, $code.$line."\n");
    }

    private function arrayEntry(Filesystem $files, string $path, string $line): void
    {
        $files->ensureDirectoryExists(dirname($path));
        $code = $files->exists($path) ? $files->get($path) : "<?php\n\nreturn [\n];\n";
        $end = strrpos($code, '];');
        if ($end === false) {
            $this->warn("Could not edit $path. Add this line yourself: $line");

            return;
        }
        $files->put($path, substr($code, 0, $end).$line."\n];\n");
    }

    private function enable(Filesystem $files, string $module): void
    {
        $path = base_path('modules_statuses.json');
        $status = $files->exists($path) ? json_decode($files->get($path), true) : [];
        $files->put($path, json_encode([...$status, $module => true], JSON_PRETTY_PRINT)."\n");
    }
}
