<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: Confiance : réclamations, demandes d'aide et avis.
 */

declare(strict_types=1);

use App\Modules\Trust\Enums\ClaimStatus;
use App\Modules\Trust\Enums\ClaimType;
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
        // Photo envoyée sans compte : elle appartient à sa commande
        Schema::table('files', static fn (Blueprint $table) => $table->foreignUuid('order_id')->nullable()->index()->constrained('orders'));
        Schema::create('claims', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->index()->constrained('orders');
            $table->string('type', 20);
            $table->text('description');
            $table->string('wish', 20);
            $table->bigInteger('wished_amount')->nullable();
            $table->text('shop_answer')->nullable();
            $table->timestampTz('shop_answer_before');
            $table->timestampTz('shop_answered_at')->nullable();
            $table->string('status', 10)->index();
            $table->string('outcome', 10)->nullable();
            $table->bigInteger('refund_amount')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignUuid('decided_by_staff_id')->nullable()->constrained('staff_members');
            $table->timestampsTz();
        });
        Check::in('claims', 'type', ClaimType::class);
        Check::in('claims', 'wish', ['partial_refund', 'full_refund', 'new_dish']);
        Check::in('claims', 'status', ClaimStatus::class);
        Check::in('claims', 'outcome', ['refund', 'new_dish']);
        Check::that('claims', 'refusal_is_explained', "status <> 'refused' OR decision_reason IS NOT NULL");
        Check::that('claims', 'refund_has_amount', "outcome IS DISTINCT FROM 'refund' OR refund_amount > 0");
        // Un seul problème ouvert par commande
        DB::statement("CREATE UNIQUE INDEX claims_one_open ON claims (order_id) WHERE status IN ('reported', 'to_decide')");
        Schema::create('claim_files', function (Blueprint $table): void {
            $table->foreignUuid('claim_id')->constrained('claims');
            $table->foreignUuid('file_id')->constrained('files');
            $table->primary(['claim_id', 'file_id']);
        });
        Schema::table('refunds', static fn (Blueprint $table) => $table->foreign('claim_id')->references('id')->on('claims'));

        Schema::create('help_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->nullable()->constrained('orders');
            $table->foreignUuid('user_id')->nullable()->constrained('users');
            $table->string('contact', 120);
            $table->text('message');
            $table->timestampTz('answer_before')->index();
            $table->text('answer')->nullable();
            $table->timestampTz('answered_at')->nullable();
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_members');
            $table->timestampsTz();
        });
        Schema::create('ratings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->unique()->constrained('orders');
            $table->foreignUuid('shop_id')->index()->constrained('shops');
            $table->unsignedSmallInteger('score');
            $table->text('comment')->nullable();
            $table->text('shop_reply')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestampsTz();
        });
        Check::that('ratings', 'score_1_to_5', 'score BETWEEN 1 AND 5');
    }
};
