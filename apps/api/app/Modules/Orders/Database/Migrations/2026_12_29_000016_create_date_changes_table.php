<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Nouvelle date proposée par la vendeuse, jour qui ne se propose plus.
 */

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée la table et ferme un jour déplacé. */
    public function up(): void
    {
        Schema::table('sale_slots', static fn (Blueprint $table) => $table->boolean('is_closed')->default(false));
        Schema::create('date_changes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders');
            $table->foreignUuid('new_slot_id')->constrained('sale_slots');
            $table->string('reason', 200);
            $table->string('answer', 10)->nullable();
            $table->timestampTz('answer_before')->index();
            $table->timestampsTz();
        });
        Check::in('date_changes', 'answer', ['accepted', 'refused']);
        // Une seule proposition sans réponse par commande
        DB::statement('CREATE UNIQUE INDEX date_changes_one_open ON date_changes (order_id) WHERE answer IS NULL');
    }
};
