<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Tout ce qui se branche au démarrage : le commun, puis chaque module.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */

declare(strict_types=1);
use App\Modules\Catalog\Providers\CatalogServiceProvider;
use App\Modules\Content\Providers\ContentServiceProvider;
use App\Modules\Identity\Providers\IdentityServiceProvider;
use App\Modules\Loyalty\Providers\LoyaltyServiceProvider;
use App\Modules\Messages\Providers\MessagesServiceProvider;
use App\Modules\Money\Providers\MoneyServiceProvider;
use App\Modules\Orders\Providers\OrdersServiceProvider;
use App\Modules\Payments\Providers\PaymentsServiceProvider;
use App\Modules\Payouts\Providers\PayoutsServiceProvider;
use App\Modules\Places\Providers\PlacesServiceProvider;
use App\Modules\Sales\Providers\SalesServiceProvider;
use App\Modules\Shops\Providers\ShopsServiceProvider;
use App\Modules\Team\Providers\TeamServiceProvider;
use App\Modules\Trust\Providers\TrustServiceProvider;
use App\Modules\Watch\Providers\WatchServiceProvider;
use App\Providers\AppServiceProvider;
use App\Shared\Bus\BusServiceProvider;
use App\Shared\SharedServiceProvider;

return [
    AppServiceProvider::class,
    BusServiceProvider::class,
    SharedServiceProvider::class,
    IdentityServiceProvider::class,
    TeamServiceProvider::class,
    MessagesServiceProvider::class,
    MoneyServiceProvider::class,
    ContentServiceProvider::class,
    PlacesServiceProvider::class,
    ShopsServiceProvider::class,
    CatalogServiceProvider::class,
    SalesServiceProvider::class,
    OrdersServiceProvider::class,
    PaymentsServiceProvider::class,
    PayoutsServiceProvider::class,
    TrustServiceProvider::class,
    LoyaltyServiceProvider::class,
    WatchServiceProvider::class,
];
