<?php

namespace Modules\Core\Events;

/**
 * Bulk writes skip model events, so the repository raises this instead, inside the same
 * transaction. The audit module listens here.
 */
final readonly class RepositoryBulkWritten
{
    // use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  class-string  $model
     * @param  'insert'|'upsert'|'update'|'delete'  $operation
     * @param  list<array<string, mixed>>  $old  Raw rows before the write.
     * @param  list<array<string, mixed>>  $new  Raw rows or changed values.
     */
    public function __construct(
        public string $model,
        public string $operation,
        public array $old,
        public array $new,
    ) {}
}
