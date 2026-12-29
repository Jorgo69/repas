<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Commandes, plats commandés avec leurs choix, et historique en ajout seul.
 */

declare(strict_types=1);

use App\Modules\Orders\Enums\OrderStatus;
use App\Shared\Database\AppendOnly;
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
        // Numéros lisibles, sans trou à combler ni verrou entre deux commandes
        DB::statement('CREATE SEQUENCE IF NOT EXISTS order_numbers');
        Schema::create('orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('reference', 20)->unique();
            $table->foreignUuid('sale_id')->index()->constrained('sales');
            $table->foreignUuid('slot_id')->constrained('sale_slots');
            $table->foreignUuid('user_id')->nullable()->index()->constrained('users');
            $table->foreignUuid('device_id')->constrained('devices');
            $table->boolean('entered_by_shop')->default(false);
            $table->char('tracking_token_hash', 64)->unique();
            $table->text('handover_code_encrypted');
            $table->string('customer_name', 80);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email')->nullable()->index();
            $table->string('receiver_name', 80)->nullable();
            $table->string('receiver_phone', 20)->nullable();
            $table->string('mode', 10);
            $table->string('place_description', 300)->nullable();
            $table->foreignUuid('landmark_id')->nullable()->constrained('landmarks');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            foreach (['dishes', 'delivery', 'payment_fee', 'total', 'commission', 'shop'] as $amount) {
                $table->bigInteger("{$amount}_amount");
            }
            $table->jsonb('rules');
            $table->string('status', 20);
            $table->timestampTz('reserved_until')->nullable();
            $table->unsignedSmallInteger('reservations')->default(1);
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'reserved_until']);
        });
        Check::in('orders', 'status', OrderStatus::class);
        Check::in('orders', 'mode', ['pickup', 'delivery']);
        Check::that('orders', 'delivery_has_place', "mode = 'pickup' OR (place_description IS NOT NULL AND distance_m IS NOT NULL)");
        // Le total montré au client est toujours la somme de ce qu'il voit
        Check::that('orders', 'total_adds_up', 'total_amount = dishes_amount + delivery_amount + payment_fee_amount');
        Check::that('orders', 'shop_adds_up', 'shop_amount = dishes_amount + delivery_amount - commission_amount');
        Check::that('orders', 'amounts_positive', 'dishes_amount > 0 AND delivery_amount >= 0 AND payment_fee_amount >= 0 AND commission_amount >= 0 AND shop_amount >= 0');

        Schema::create('order_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->index()->constrained('orders');
            $table->foreignUuid('sale_dish_id')->index()->constrained('sale_dishes');
            $table->string('dish_name', 80);
            $table->bigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedSmallInteger('position')->default(0);
        });
        Check::that('order_items', 'quantity_positive', 'quantity > 0');
        Schema::create('order_item_options', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_item_id')->index()->constrained('order_items')->cascadeOnDelete();
            $table->foreignUuid('option_id')->nullable()->constrained('options');
            $table->string('group_name', 60);
            $table->string('option_name', 60);
            $table->bigInteger('extra_price');
        });
        Schema::create('order_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->index()->constrained('orders');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('actor_type', 10);
            $table->uuid('actor_id')->nullable();
            $table->uuid('device_id')->nullable();
            $table->uuid('request_id');
            $table->text('reason')->nullable();
            $table->jsonb('changes')->nullable();
            $table->timestampTz('created_at');
        });
        Check::in('order_events', 'actor_type', ['customer', 'shop', 'courier', 'staff', 'system']);
        AppendOnly::on('order_events');
        Schema::table('consents', static fn (Blueprint $table) => $table->foreign('order_id')->references('id')->on('orders'));
        Schema::table('money_moves', static fn (Blueprint $table) => $table->foreign('order_id')->references('id')->on('orders'));
    }
};
