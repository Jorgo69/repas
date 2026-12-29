<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Réglages versionnés, traces et clés « une seule fois ».
 */

declare(strict_types=1);

use App\Shared\Database\AppendOnly;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        Schema::create('setting_versions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('key', 60);
            $table->jsonb('value');
            $table->timestampTz('applies_from', 6);
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_members');
            $table->string('reason')->nullable();
            $table->timestampsTz();
            $table->unique(['key', 'applies_from']);
        });
        AppendOnly::on('setting_versions');

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_members');
            $table->string('action', 60);
            $table->string('subject_type', 40);
            $table->uuid('subject_id')->nullable();
            $table->jsonb('details')->nullable();
            $table->uuid('request_id');
            $table->uuid('device_id')->nullable();
            $table->timestampTz('created_at')->index();
            $table->index(['subject_type', 'subject_id']);
        });
        AppendOnly::on('audit_logs');

        Schema::create('request_keys', function (Blueprint $table): void {
            $table->uuid('device_id');
            $table->string('owner', 64);
            $table->uuid('key');
            $table->string('request_hash', 64);
            $table->text('response');
            $table->timestampTz('expires_at')->index();
            $table->primary(['device_id', 'owner', 'key']);
        });
    }
};
