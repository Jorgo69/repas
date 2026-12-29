<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Garde un signalement. Assez de personnes différentes et connues : le contenu est masqué en attendant l'équipe.
 */

declare(strict_types=1);

namespace App\Modules\Content\Handlers;

use App\Modules\Content\Commands\ReportContent;
use App\Modules\Content\Enums\Signal;
use App\Modules\Content\Services\Moderation;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ReportContentHandler implements CommandHandler
{
    public function __construct(private readonly Moderation $moderation, private readonly Settings $settings) {}

    /**
     * @param  ReportContent  $command
     *
     * @throws ApiException 404 contenu inconnu ou déjà masqué
     */
    public function handle(Command $command): null
    {
        $subject = $this->moderation->subject($command->type);
        if (! $subject->isPublic($command->subjectId)) {
            throw new ApiException(ErrorCode::NotFound);
        }
        $where = ['subject_type' => $command->type->value, 'subject_id' => $command->subjectId];
        DB::table('content_reports')->insertOrIgnore([...$where,
            'id' => (string) Str::uuid7(), 'device_id' => $command->deviceId, 'user_id' => $command->userId,
            'reason' => $command->reason, 'comment' => $command->comment, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->moderation->flag($command->type, $command->subjectId, [Signal::Reported]);

        // Un appareil peut s'inventer : seuls les comptes connectés comptent pour masquer.
        // Une décision de l'équipe remet le compte à zéro
        $since = DB::table('moderation_items')->where($where)->where('status', 'accepted')->max('decided_at');
        $people = DB::table('content_reports')->where($where)->whereNotNull('user_id')->when($since, static fn ($q) => $q->where('created_at', '>', $since))->distinct()->count('user_id');
        if ($people >= $this->settings->int('reports_before_hiding')) {
            $subject->hide($command->subjectId);
        }

        return null;
    }
}
