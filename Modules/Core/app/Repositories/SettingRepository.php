<?php

namespace Modules\Core\Repositories;

use Modules\Core\Models\Setting;

class SettingRepository extends BaseRepository
{
    protected bool $cacheable = true;

    public function model(): string
    {
        return Setting::class;
    }
}
