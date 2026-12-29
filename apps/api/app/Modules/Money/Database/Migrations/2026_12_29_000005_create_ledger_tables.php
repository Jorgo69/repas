<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Comptes, mouvements et lignes d'argent. La base refuse un mouvement dont la somme n'est pas 0.
 */

declare(strict_types=1);

use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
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
        Schema::create('money_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type', 30);
            $table->uuid('shop_id')->nullable();
            $table->timestampsTz();
        });
        // NULLS NOT DISTINCT : un seul compte « commission », pas un par ligne vide
        DB::statement('ALTER TABLE money_accounts ADD CONSTRAINT money_accounts_one UNIQUE NULLS NOT DISTINCT (type, shop_id)');
        Check::in('money_accounts', 'type', AccountType::class);
        Check::that('money_accounts', 'shop', "(type LIKE 'shop_%') = (shop_id IS NOT NULL)");

        Schema::create('money_moves', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('reason', 30);
            $table->uuid('order_id')->nullable()->index();
            $table->uuid('withdrawal_id')->nullable()->index();
            $table->uuid('refund_id')->nullable()->index();
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_members');
            $table->uuid('request_id');
            $table->text('comment')->nullable();
            $table->string('unique_key')->unique();
            $table->timestampTz('created_at')->index();
        });
        Check::in('money_moves', 'reason', MoveReason::class);
        Check::that('money_moves', 'explained', "reason <> 'correction' OR comment IS NOT NULL");
        AppendOnly::on('money_moves');

        Schema::create('money_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('move_id')->constrained('money_moves');
            $table->foreignUuid('account_id')->constrained('money_accounts')->index();
            $table->bigInteger('amount');
        });
        Check::that('money_lines', 'not_empty', 'amount <> 0');
        AppendOnly::on('money_lines');

        // Vérifié au moment d'enregistrer, quand toutes les lignes du mouvement sont là
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION check_move_is_balanced() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF (SELECT sum(amount) FROM money_lines WHERE move_id = NEW.move_id) <> 0 THEN
                    RAISE EXCEPTION 'Mouvement d''argent déséquilibré : %', NEW.move_id;
                END IF;
                RETURN NULL;
            END $$;
            CREATE CONSTRAINT TRIGGER money_lines_balanced AFTER INSERT ON money_lines
                DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION check_move_is_balanced();
            SQL);
    }
};
