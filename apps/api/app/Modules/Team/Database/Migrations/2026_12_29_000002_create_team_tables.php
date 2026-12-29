<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Membres de l'équipe et leurs rôles.
 */

declare(strict_types=1);

use App\Modules\Team\Enums\Role;
use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->text('totp_secret_encrypted')->nullable();
            $table->timestampTz('totp_confirmed_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestampsTz();
        });
        Check::in('staff_members', 'status', ['active', 'disabled']);

        Schema::create('staff_roles', function (Blueprint $table): void {
            $table->foreignUuid('staff_id')->constrained('staff_members')->cascadeOnDelete();
            $table->string('role', 20);
            $table->primary(['staff_id', 'role']);
        });
        Check::in('staff_roles', 'role', Role::class);
    }
};
