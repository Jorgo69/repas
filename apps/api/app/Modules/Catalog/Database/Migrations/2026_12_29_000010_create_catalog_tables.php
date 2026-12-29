<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Tables du catalogue : catégories, plats modèles, plats et leurs options (décision 08).
 */

declare(strict_types=1);

use App\Modules\Catalog\Enums\CategoryStatus;
use App\Modules\Catalog\Enums\DishStatus;
use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 60)->unique();
            $table->unsignedInteger('position')->default(100);
            $table->string('status', 20);
            $table->foreignUuid('proposed_by_shop_id')->nullable()->constrained('shops');
            $table->timestampsTz();
        });
        Check::in('categories', 'status', CategoryStatus::class);

        Schema::create('dish_templates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')->constrained('categories');
            $table->string('name', 80)->unique();
            $table->foreignUuid('photo_file_id')->nullable()->constrained('files');
            $table->bigInteger('suggested_price')->nullable();
            $table->jsonb('option_groups');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('dishes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->index()->constrained('shops');
            $table->foreignUuid('category_id')->index()->constrained('categories');
            $table->foreignUuid('template_id')->nullable()->constrained('dish_templates');
            $table->string('name', 80);
            $table->string('description', 500)->nullable();
            $table->foreignUuid('photo_file_id')->nullable()->constrained('files');
            $table->bigInteger('price');
            $table->string('status', 20);
            $table->timestampsTz();
        });
        Check::in('dishes', 'status', DishStatus::class);
        Check::that('dishes', 'price_positive', 'price > 0');

        Schema::create('option_groups', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('dish_id')->index()->constrained('dishes');
            $table->string('name', 60);
            $table->unsignedSmallInteger('min_choices');
            $table->unsignedSmallInteger('max_choices');
            $table->unsignedInteger('position');
            // Une option déjà commandée ne s'efface pas : elle s'archive
            $table->boolean('is_archived')->default(false);
            $table->timestampsTz();
        });
        Check::that('option_groups', 'choices_in_order', 'max_choices >= 1 AND min_choices <= max_choices');

        Schema::create('options', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('option_group_id')->index()->constrained('option_groups');
            $table->string('name', 60);
            $table->bigInteger('extra_price');
            $table->unsignedInteger('position');
            $table->boolean('is_archived')->default(false);
            $table->timestampsTz();
        });
        Check::that('options', 'extra_price_positive', 'extra_price >= 0');
    }
};
