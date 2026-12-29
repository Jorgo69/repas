<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Tables des lieux : villes, repères connus, prix modèles de livraison (décisions 15 et 16).
 */

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 60)->unique();
            $table->boolean('is_open')->default(true);
            $table->timestampsTz();
        });
        Schema::create('landmarks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('city_id')->constrained('cities');
            $table->string('name', 100);
            // Sans accents ni majuscules, pour chercher en tapant vite
            $table->string('search_name', 100)->index();
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->unique(['city_id', 'name']);
        });
        Schema::create('delivery_tiers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('city_id')->constrained('cities');
            $table->unsignedInteger('max_distance_m');
            // Vide : ce palier n'existe plus à partir de cette date
            $table->bigInteger('price')->nullable();
            $table->timestampTz('applies_from');
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_members');
            $table->timestampsTz();
            $table->unique(['city_id', 'max_distance_m', 'applies_from']);
        });
        Check::that('delivery_tiers', 'price_positive', 'price >= 0');
        Check::that('landmarks', 'in_benin', 'latitude BETWEEN 6 AND 13 AND longitude BETWEEN 0.5 AND 4');
    }
};
