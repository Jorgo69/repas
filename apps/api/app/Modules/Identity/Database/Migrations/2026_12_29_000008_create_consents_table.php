<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Preuves que la personne a lu et accepté un texte. Ajout seul.
 */

declare(strict_types=1);

use App\Shared\Database\AppendOnly;
use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée la table. */
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('users');
            $table->uuid('order_id')->nullable()->index();
            $table->string('document', 20);
            $table->string('version', 20);
            $table->timestampTz('accepted_at');
        });
        Check::in('consents', 'document', ['vendor_terms', 'client_terms', 'privacy']);
        Check::that('consents', 'has_owner', 'user_id IS NOT NULL OR order_id IS NOT NULL');
        AppendOnly::on('consents');
    }
};
