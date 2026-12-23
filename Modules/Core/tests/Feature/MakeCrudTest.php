<?php

namespace Modules\Core\Tests\Feature;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MarkCrudTest extends TestCase
{
    public function test_generator_handles_every_field_type(): void
    {
        $module = base_path('Modules/GeneratorCheck');
        $statuses = base_path('modules_statuses.json');
        $original = File::get($statuses);

        try {
            $this->artisan('core:make-crud',[
                'module' => 'GeneratorCheck',
                'model' => 'Sample',
                'fields' => ['title:string', 'notes:text', 'seats:integer', 'budget:decimal', 'urgent:boolean', 'closes_on:date'],
                '--raw' => true,
            ])->assertSuccessful();

            foreach (File::allFiles($module) as $file) {
                if ($file->getExtension() === 'php') {
                    $lint = new Process([PHP_BINARY, '-1', $file->getPathname()]);
                    $this->assertSame(0, $lint->run(), $lint->getOutput());
                }
            }
        } finally {
            File::deleteDirectory($module);
            File::put($statuses, $original);
        }
    }
}
