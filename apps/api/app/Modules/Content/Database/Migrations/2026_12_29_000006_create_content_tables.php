<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Tables du contrôle des contenus : fichiers, contenus à vérifier, mots interdits, signalements (décision 21).
 */

declare(strict_types=1);

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Enums\ReviewState;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Enums\TermLevel;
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
        Schema::create('files', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('purpose', 20);
            $table->string('visibility', 10);
            $table->string('review_state', 20);
            // Personne qui l'a envoyée ; vide pour l'équipe ou un visiteur
            $table->foreignUuid('user_id')->nullable()->index()->constrained('users');
            // Empreinte de l'image : retrouve une copie, même allégée
            $table->bigInteger('fingerprint')->nullable();
            $table->string('refusal_reason')->nullable();
            $table->unsignedInteger('size_bytes');
            $table->timestampsTz();
        });
        Check::in('files', 'purpose', FilePurpose::class);
        Check::in('files', 'visibility', ['public', 'private']);
        Check::in('files', 'review_state', ReviewState::class);

        Schema::create('moderation_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('subject_type', 20);
            $table->uuid('subject_id');
            $table->unsignedSmallInteger('score');
            $table->jsonb('signals');
            $table->string('status', 20)->default('waiting');
            $table->string('reason')->nullable();
            $table->foreignUuid('staff_id')->nullable()->constrained('staff_members');
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'score']);
        });
        Check::in('moderation_items', 'subject_type', SubjectType::class);
        Check::in('moderation_items', 'status', ['waiting', 'accepted', 'removed']);
        // Un contenu n'attend qu'une fois : les raisons s'ajoutent à la même ligne
        DB::statement("CREATE UNIQUE INDEX moderation_items_one_waiting ON moderation_items (subject_type, subject_id) WHERE status = 'waiting'");

        Schema::create('blocked_terms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('term', 60)->unique();
            $table->string('language', 20)->nullable();
            $table->string('level', 10);
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('staff_id')->constrained('staff_members');
            $table->timestampsTz();
        });
        Check::in('blocked_terms', 'level', TermLevel::class);

        Schema::create('content_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('subject_type', 20);
            $table->uuid('subject_id');
            $table->foreignUuid('device_id')->constrained('devices');
            $table->foreignUuid('user_id')->nullable()->constrained('users');
            $table->string('reason', 20);
            $table->string('comment', 300)->nullable();
            $table->timestampsTz();
            $table->unique(['subject_type', 'subject_id', 'device_id']);
        });
        Check::in('content_reports', 'subject_type', ['shop', 'dish', 'rating']);
        Check::in('content_reports', 'reason', ['contact', 'fake', 'offensive', 'other']);
    }
};
