<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Argent sortant : retraits, remboursements, contrôles de caisse. Tout est envoyé à la main.
 */

declare(strict_types=1);

use App\Modules\Payouts\Enums\RefundCause;
use App\Modules\Payouts\Enums\RefundStatus;
use App\Modules\Payouts\Enums\WithdrawalStatus;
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
        DB::statement('CREATE SEQUENCE IF NOT EXISTS payout_numbers');
        Schema::create('withdrawals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('reference', 20)->unique();
            $table->foreignUuid('shop_id')->index()->constrained('shops');
            $table->foreignUuid('payout_account_id')->constrained('payout_accounts');
            $table->bigInteger('amount');
            $table->bigInteger('fee_amount');
            $table->bigInteger('net_amount');
            $table->string('status', 10);
            $this->sending($table);
            $table->string('failure_reason', 200)->nullable();
            $table->timestampsTz();
        });
        Check::in('withdrawals', 'status', WithdrawalStatus::class);
        Check::that('withdrawals', 'adds_up', 'amount = net_amount + fee_amount AND net_amount > 0 AND fee_amount >= 0');
        // Une seule demande ouverte par boutique, même si deux téléphones cliquent ensemble
        DB::statement("CREATE UNIQUE INDEX withdrawals_one_open ON withdrawals (shop_id) WHERE status IN ('requested', 'taken')");

        Schema::create('refunds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('reference', 20)->unique();
            $table->foreignUuid('order_id')->index()->constrained('orders');
            $table->foreignUuid('payment_id')->nullable()->unique()->constrained('payments');
            $table->uuid('claim_id')->nullable();
            $table->string('cause', 20);
            $table->bigInteger('payment_fee_kept')->default(0);
            $table->bigInteger('send_fee_amount')->default(0);
            $table->bigInteger('amount');
            $table->bigInteger('charged_to_shop')->default(0);
            $table->string('status', 10);
            $table->foreignUuid('decided_by_staff_id')->nullable()->constrained('staff_members');
            $this->sending($table);
            $table->string('failure_reason', 200)->nullable();
            $table->timestampsTz();
        });
        Check::in('refunds', 'status', RefundStatus::class);
        Check::in('refunds', 'cause', RefundCause::class);
        Check::that('refunds', 'positive', 'amount > 0 AND send_fee_amount >= 0 AND payment_fee_kept >= 0 AND charged_to_shop >= 0');
        foreach (['withdrawals', 'refunds'] as $table) {
            Check::in($table, 'paid_from', ['own_funds', 'aggregator']);
            Check::that($table, 'sent_is_proved', "status <> 'sent' OR (paid_from IS NOT NULL AND sent_reference IS NOT NULL AND proof_file_id IS NOT NULL AND sent_at IS NOT NULL)");
        }

        Schema::create('cash_checks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->bigInteger('expected_amount');
            $table->bigInteger('real_amount');
            $table->foreignUuid('staff_id')->constrained('staff_members');
            $table->text('comment')->nullable();
            $table->timestampTz('created_at')->index();
        });
        Check::that('cash_checks', 'gap_is_explained', 'expected_amount = real_amount OR comment IS NOT NULL');
        AppendOnly::on('cash_checks');
        Schema::table('money_moves', function (Blueprint $table): void {
            $table->foreign('withdrawal_id')->references('id')->on('withdrawals');
            $table->foreign('refund_id')->references('id')->on('refunds');
        });
    }

    /** Colonnes communes à tout envoi fait par l'équipe. */
    private function sending(Blueprint $table): void
    {
        $table->foreignUuid('taken_by_staff_id')->nullable()->constrained('staff_members');
        $table->string('paid_from', 12)->nullable();
        $table->bigInteger('send_cost')->nullable();
        $table->string('sent_reference', 80)->nullable();
        $table->foreignUuid('proof_file_id')->nullable()->constrained('files');
        $table->timestampTz('sent_at')->nullable();
    }
};
