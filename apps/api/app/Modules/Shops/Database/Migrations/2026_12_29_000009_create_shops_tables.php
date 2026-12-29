<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Tables des boutiques : fiche, vérifications, numéros de retrait, prix de livraison propres.
 */

declare(strict_types=1);

use App\Modules\Shops\Enums\Network;
use App\Modules\Shops\Enums\ShopStatus;
use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained('users');
            $table->string('name', 60);
            $table->string('slug', 80)->unique();
            $table->foreignUuid('photo_file_id')->nullable()->constrained('files');
            $table->foreignUuid('city_id')->constrained('cities');
            // Lieu : jamais public
            $table->string('place_description', 300);
            $table->foreignUuid('landmark_id')->nullable()->constrained('landmarks');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('delivery_prices', 10)->default('platform');
            $table->unsignedInteger('max_delivery_distance_m')->nullable();
            $table->string('status', 20)->default('incomplete');
            $table->string('status_reason')->nullable();
            // Masquée après des signalements, en attendant l'équipe
            $table->boolean('is_hidden')->default(false);
            $table->timestampsTz();
        });
        Check::in('shops', 'status', ShopStatus::class);
        Check::in('shops', 'delivery_prices', ['platform', 'own']);
        Check::that('shops', 'whole_position', '(latitude IS NULL) = (longitude IS NULL)');

        Schema::create('shop_reviews_by_team', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->index()->constrained('shops');
            $table->foreignUuid('id_document_file_id')->constrained('files');
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_members');
            $table->string('result', 20)->nullable();
            $table->string('reason')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
        });
        Check::in('shop_reviews_by_team', 'result', ['approved', 'to_fix', 'refused']);
        DB::statement('CREATE UNIQUE INDEX shop_reviews_one_waiting ON shop_reviews_by_team (shop_id) WHERE result IS NULL');

        Schema::create('payout_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->index()->constrained('shops');
            $table->string('network', 10);
            $table->text('phone_encrypted');
            $table->string('phone_last4', 4);
            $table->string('holder_name', 80);
            $table->timestampTz('verified_at')->nullable();
            $table->timestampTz('usable_from');
            $table->boolean('is_default');
            $table->timestampsTz();
        });
        Check::in('payout_accounts', 'network', Network::class);
        DB::statement('CREATE UNIQUE INDEX payout_accounts_one_default ON payout_accounts (shop_id) WHERE is_default');

        Schema::create('shop_delivery_tiers', function (Blueprint $table): void {
            $table->foreignUuid('shop_id')->constrained('shops');
            $table->unsignedInteger('max_distance_m');
            $table->bigInteger('price');
            $table->primary(['shop_id', 'max_distance_m']);
        });
        Check::that('shop_delivery_tiers', 'price_positive', 'price >= 0');
    }
};
