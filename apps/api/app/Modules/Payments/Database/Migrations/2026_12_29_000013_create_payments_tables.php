<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:01
 *
 * @ Description: Paiements et confirmations reçues de l'agrégateur.
 */

declare(strict_types=1);

use App\Modules\Payments\Enums\PaymentIssue;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->index()->constrained('orders');
            $table->string('provider', 20);
            $table->string('merchant_reference', 40)->unique();
            $table->string('provider_reference', 60)->nullable()->unique();
            $table->text('pay_url_encrypted')->nullable();
            // Demandé à l'agrégateur, sans ses frais s'il les ajoute lui-même
            $table->bigInteger('asked_amount');
            $table->bigInteger('amount');
            $table->bigInteger('debited_amount')->nullable();
            $table->bigInteger('provider_fee')->nullable();
            $table->string('status', 20);
            $table->string('issue', 10)->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('issue_resolved_at')->nullable();
            $table->unsignedSmallInteger('checks')->default(0);
            $table->timestampTz('next_check_at')->nullable()->index();
            $table->timestampsTz();
        });
        Check::in('payments', 'status', PaymentStatus::class);
        Check::in('payments', 'issue', PaymentIssue::class);

        Schema::create('payment_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('provider', 20);
            $table->string('external_id', 80);
            $table->jsonb('payload');
            $table->timestampTz('processed_at')->nullable();
            $table->timestampTz('created_at');
            // Un message reçu deux fois ne compte qu'une fois
            $table->unique(['provider', 'external_id']);
        });
    }
};
