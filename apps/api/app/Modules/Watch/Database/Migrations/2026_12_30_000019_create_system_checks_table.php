<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Dernier résultat de chaque contrôle technique.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Une ligne par contrôle : la dernière réussite et le dernier échec. */
    public function up(): void
    {
        Schema::create('system_checks', function (Blueprint $table): void {
            $table->string('name', 30)->primary();
            $table->timestampTz('ok_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->string('detail', 300)->nullable();
            $table->timestampsTz();
        });
    }
};
