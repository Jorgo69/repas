<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:19
 *
 * @ Description: Livraison : liens des livreurs, remise, problème, libération de l'argent.
 */

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée la table et complète les commandes. */
    public function up(): void
    {
        Schema::create('courier_links', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('sale_id')->index()->constrained('sales');
            $table->string('courier_name', 80);
            $table->string('courier_phone', 20)->nullable();
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignUuid('courier_link_id')->nullable()->index()->constrained('courier_links');
            $table->string('delivery_problem', 20)->nullable();
            $table->string('delivery_proof', 10)->nullable();
            // Moment de la remise, ou de l'absence du client
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('released_at')->nullable();
            $table->timestampTz('call_requested_at')->nullable();
        });
        Check::in('orders', 'delivery_problem', ['not_found', 'accident', 'other']);
        Check::in('orders', 'delivery_proof', ['code', 'declared']);
        Check::that('orders', 'delivered_has_date', "status NOT IN ('delivered', 'customer_absent') OR delivered_at IS NOT NULL");
    }
};
