<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use Modules\Core\Providers\BaseModuleServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    BaseModuleServiceProvider::class,
];
