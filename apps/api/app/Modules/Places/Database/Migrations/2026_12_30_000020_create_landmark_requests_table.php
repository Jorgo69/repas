<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: Repères les plus connus, repères vérifiés, et lieux qui manquent : cherchés par des clients ou proposés par des vendeuses.
 */

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Complète les repères et crée la file des lieux manquants. */
    public function up(): void
    {
        Schema::table('landmarks', function (Blueprint $table): void {
            $table->boolean('is_main')->default(false);
            // Position confirmée par l'équipe : elle fixe le prix de la livraison
            $table->boolean('is_checked')->default(false);
        });
        Schema::create('landmark_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // Vide : un client a cherché ce lieu, sans plus
            $table->foreignUuid('shop_id')->nullable()->constrained('shops')->cascadeOnDelete();
            $table->foreignUuid('city_id')->nullable()->constrained('cities');
            $table->string('name', 100);
            $table->string('search_name', 100);
            $table->string('note', 300)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('times')->default(1);
            $table->string('status', 10)->default('open')->index();
            $table->foreignUuid('landmark_id')->nullable()->constrained('landmarks');
            $table->timestampsTz();
        });
        Check::in('landmark_requests', 'status', ['open', 'added', 'refused']);
        Check::that('landmark_requests', 'in_benin', 'latitude BETWEEN 6 AND 13 AND longitude BETWEEN 0.5 AND 4');
        // Dix personnes qui cherchent le même lieu font une seule ligne, avec un compteur
        DB::connection()->getPdo()->exec('CREATE UNIQUE INDEX landmark_requests_one_search ON landmark_requests (search_name) WHERE shop_id IS NULL');
    }
};
