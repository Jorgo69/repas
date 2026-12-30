<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Abonnés d'une boutique, liste « Prévenez-moi », commande saisie par la vendeuse.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les deux listes et marque les commandes reçues en privé. */
    public function up(): void
    {
        Schema::create('followers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained('shops');
            $table->string('email', 120);
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('stopped_at')->nullable();
            $table->timestampsTz();
            $table->unique(['shop_id', 'email']);
        });
        Schema::create('waiting_list', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // Une vente à venir peut être refaite : l'attente part avec le plat
            $table->foreignUuid('sale_dish_id')->constrained('sale_dishes')->cascadeOnDelete();
            $table->string('email', 120);
            $table->timestampTz('notified_at')->nullable()->index();
            $table->timestampsTz();
            $table->unique(['sale_dish_id', 'email']);
        });
        Schema::table('orders', static fn (Blueprint $table) => $table->boolean('is_entered_by_shop')->default(false));
    }
};
