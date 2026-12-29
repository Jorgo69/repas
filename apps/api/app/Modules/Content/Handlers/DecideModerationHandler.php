<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Applique la décision de l'équipe, une seule fois, et la note au journal.
 */

declare(strict_types=1);

namespace App\Modules\Content\Handlers;

use App\Modules\Content\Commands\DecideModeration;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\Moderation;
use App\Shared\Audit\Audit;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

final class DecideModerationHandler implements CommandHandler
{
    public function __construct(private readonly Moderation $moderation, private readonly Audit $audit) {}

    /**
     * @param  DecideModeration  $command
     *
     * @throws ApiException 404 inconnu, 409 déjà décidé par un collègue
     */
    public function handle(Command $command): null
    {
        return DB::transaction(function () use ($command): null {
            $item = DB::table('moderation_items')->where('id', $command->itemId)->lockForUpdate()->first() ?? throw new ApiException(ErrorCode::NotFound);
            if ($item->status !== 'waiting') {
                throw new ApiException(ErrorCode::AlreadyTaken);
            }
            DB::table('moderation_items')->where('id', $item->id)->update([
                'status' => $command->accept ? 'accepted' : 'removed', 'reason' => $command->reason, 'staff_id' => $command->staffId, 'decided_at' => now(), 'updated_at' => now(),
            ]);
            $subject = $this->moderation->subject(SubjectType::from((string) $item->subject_type));
            $command->accept ? $subject->accept($item->subject_id) : $subject->remove($item->subject_id, (string) $command->reason);
            $this->audit->record($command->accept ? 'content.accepted' : 'content.removed', (string) $item->subject_type, $item->subject_id, ['raison' => $command->reason]);

            return null;
        });
    }
}
