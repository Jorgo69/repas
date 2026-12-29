<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Personnes, appareils, sessions et codes de connexion.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        // Une personne = un seul compte, qu'elle achète, vende ou fasse les deux
        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->string('phone', 20)->nullable()->unique();
            $table->string('email')->nullable()->unique();
            $table->timestampTz('phone_verified_at')->nullable();
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestampsTz();
        });
        Check::in('users', 'status', ['active', 'closed']);
        Check::that('users', 'reachable', 'phone IS NOT NULL OR email IS NOT NULL');

        Schema::create('devices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained();
            $table->string('user_agent')->nullable();
            $table->timestampTz('last_seen_at');
            $table->timestampTz('blocked_at')->nullable();
            $table->timestampsTz();
        });

        // Le jeton n'est jamais gardé, seulement son empreinte
        Schema::create('sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('owner_type', 10);
            $table->uuid('owner_id');
            $table->foreignUuid('device_id')->nullable()->constrained();
            $table->string('token_hash', 64)->unique();
            $table->timestampTz('last_used_at');
            $table->timestampTz('expires_at');
            $table->timestampsTz();
            $table->index(['owner_type', 'owner_id']);
        });
        Check::in('sessions', 'owner_type', ['user', 'staff']);

        Schema::create('login_codes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('device_id')->constrained();
            $table->string('contact');
            $table->string('code_hash');
            $table->string('purpose', 20);
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampsTz();
            $table->index(['contact', 'purpose']);
        });
    }
};
