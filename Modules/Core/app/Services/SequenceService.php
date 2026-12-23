<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Gap-free numbers that are safe under concurrency (employee ID, letter and ticket numbers). */
class SequenceService
{
    /** Call inside the transaction that saves the record, so a rollback also returns the number. */
    public function next(string $key): int
    {
        return DB::transaction(function () use ($key) {
            DB::table('sequences')->insertOrIgnore(['id' => (string) Str::uuid7(), 'key' => $key, 'value' => 0]);
            $value = (int) DB::table('sequences')->where('key', $key)->lockForUpdate()->value('value') + 1;
            DB::table('sequences')->where('key', $key)->update(['value' => $value]);

            return $value;
        });
    }
}
