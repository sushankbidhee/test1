<?php

namespace Modules\Core\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Cache\RepositoryCacheManager;

#[Signature('repository:flush {table* : tables changed outside the application}')]
#[Description('Invalidate cached repository results for the given tables')]
class FlushRepositoryCacheCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(RepositoryCacheManager $cache): int
    {
        $cache->flush(...$this->argument('table'));
        $this->info('Flushed');

        return self::SUCCESS;
    }
}
