<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Note les actions sensibles de l'équipe : qui, quoi, quand, depuis quel appareil.
 */

declare(strict_types=1);

namespace App\Shared\Audit;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Audit
{
    /**
     * Ajoute une trace. Ne jamais y mettre un numéro, un code ou une pièce.
     *
     * @param  array<string, mixed>  $details
     */
    public function record(string $action, string $subjectType, ?string $subjectId = null, array $details = [], ?string $staffId = null): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid7(),
            'staff_id' => $staffId ?? Auth::guard('staff')->id(),
            'action' => $action, 'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'details' => json_encode($details),
            'request_id' => Context::get('request_id') ?? (string) Str::uuid7(),
            'device_id' => Context::get('device_id'),
            'created_at' => now(),
        ]);
    }
}
