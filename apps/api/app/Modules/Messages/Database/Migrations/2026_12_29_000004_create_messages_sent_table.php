<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Messages envoyés, chacun une seule fois.
 */

declare(strict_types=1);

use App\Modules\Messages\Enums\Channel;
use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        Schema::create('messages_sent', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('channel', 10);
            $table->string('recipient');
            $table->string('template', 60);
            $table->string('subject_type', 40)->nullable();
            $table->uuid('subject_id')->nullable();
            $table->string('status', 10)->default('waiting');
            $table->string('unique_key')->unique();
            $table->timestampsTz();
        });
        Check::in('messages_sent', 'channel', Channel::class);
        Check::in('messages_sent', 'status', ['waiting', 'sent', 'failed']);
    }
};
