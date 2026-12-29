<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Shared\Bus\BusServiceProvider;

return [
    AppServiceProvider::class,
    BusServiceProvider::class,
];
