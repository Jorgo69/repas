<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Tables des ventes : semaine type, semaines sautées, ventes, plats en vente et créneaux.
 */

declare(strict_types=1);

use App\Modules\Sales\Enums\SaleStatus;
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
        // Noms sans accents ni majuscules, pour la recherche
        Schema::table('dishes', static fn (Blueprint $table) => $table->string('search_name', 80)->default(''));
        Schema::table('shops', static fn (Blueprint $table) => $table->string('search_name', 60)->default(''));

        Schema::create('weekly_plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->index()->constrained('shops');
            $table->string('name', 60);
            $table->unsignedSmallInteger('opens_day');
            $table->time('opens_time');
            $table->unsignedSmallInteger('closes_day');
            $table->time('closes_time');
            $table->boolean('allows_pickup');
            $table->boolean('allows_delivery');
            $table->string('status', 10)->default('active');
            $table->date('paused_until')->nullable();
            $table->timestampsTz();
        });
        Check::in('weekly_plans', 'status', ['active', 'paused']);
        Check::that('weekly_plans', 'days', 'opens_day BETWEEN 1 AND 7 AND closes_day BETWEEN 1 AND 7');

        Schema::create('weekly_plan_dishes', function (Blueprint $table): void {
            $table->foreignUuid('weekly_plan_id')->constrained('weekly_plans')->cascadeOnDelete();
            $table->foreignUuid('dish_id')->constrained('dishes');
            $table->bigInteger('price');
            $table->unsignedInteger('max_quantity');
            $table->unsignedInteger('max_per_customer')->nullable();
            $table->primary(['weekly_plan_id', 'dish_id']);
        });
        Schema::create('weekly_plan_slots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('weekly_plan_id')->index()->constrained('weekly_plans')->cascadeOnDelete();
            $table->unsignedSmallInteger('days_after_closing');
            $table->time('starts_time');
            $table->time('ends_time');
        });
        Schema::create('weekly_plan_skips', function (Blueprint $table): void {
            $table->foreignUuid('weekly_plan_id')->constrained('weekly_plans')->cascadeOnDelete();
            $table->date('week_start');
            $table->primary(['weekly_plan_id', 'week_start']);
        });

        Schema::create('sales', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->index()->constrained('shops');
            $table->string('slug', 90)->unique();
            $table->timestampTz('opens_at');
            $table->timestampTz('closes_at');
            $table->boolean('allows_pickup');
            $table->boolean('allows_delivery');
            $table->string('status', 10);
            $table->string('cancel_reason', 200)->nullable();
            $table->foreignUuid('weekly_plan_id')->nullable()->constrained('weekly_plans')->nullOnDelete();
            $table->date('week_start')->nullable();
            // « Seulement cette semaine » : la semaine type ne l'écrase plus
            $table->boolean('is_custom')->default(false);
            $table->timestampTz('opened_at')->nullable();
            $table->timestampTz('reminded_at')->nullable();
            $table->timestampsTz();
            // Deux horloges en même temps ne créent pas deux fois la même vente
            $table->unique(['weekly_plan_id', 'week_start']);
            $table->index(['status', 'opens_at']);
            $table->index(['status', 'closes_at']);
        });
        Check::in('sales', 'status', SaleStatus::class);
        Check::that('sales', 'dates_in_order', 'opens_at < closes_at');

        Schema::create('sale_dishes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignUuid('dish_id')->index()->constrained('dishes');
            $table->bigInteger('price');
            $table->unsignedInteger('max_quantity');
            $table->unsignedInteger('max_per_customer')->nullable();
            $table->unsignedInteger('taken_quantity')->default(0);
            $table->unsignedInteger('position')->default(0);
            $table->timestampsTz();
            $table->unique(['sale_id', 'dish_id']);
        });
        // Dernier rempart contre la survente
        Check::that('sale_dishes', 'never_oversold', 'taken_quantity BETWEEN 0 AND max_quantity');
        Check::that('sale_dishes', 'price_positive', 'price > 0');

        Schema::create('sale_slots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('sale_id')->index()->constrained('sales')->cascadeOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
        });
        Check::that('sale_slots', 'hours_in_order', 'starts_at < ends_at');
        Schema::create('sale_sold_out_options', function (Blueprint $table): void {
            $table->foreignUuid('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignUuid('option_id')->constrained('options');
            $table->primary(['sale_id', 'option_id']);
        });
        DB::statement('CREATE INDEX sale_slots_starts_at ON sale_slots (starts_at)');
    }
};
