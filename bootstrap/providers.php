<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\MultitenancyServiceProvider;

return [
    MultitenancyServiceProvider::class,
    AppServiceProvider::class,
    FortifyServiceProvider::class,
];
