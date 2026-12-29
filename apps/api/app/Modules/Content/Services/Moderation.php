<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: File des contenus à vérifier : y ajouter, y décider.
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Contracts\ModeratedSubject;
use App\Modules\Content\Enums\Signal;
use App\Modules\Content\Enums\SubjectType;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Moderation
{
    /** @param  iterable<ModeratedSubject>  $subjects */
    public function __construct(#[Tag(ModeratedSubject::TAG)] private readonly iterable $subjects) {}

    /**
     * Demande une vérification. Un contenu déjà en attente garde sa ligne et reçoit les nouvelles raisons.
     *
     * @param  list<Signal>  $signals
     */
    public function flag(SubjectType $type, string $id, array $signals): void
    {
        if ($signals === []) {
            return;
        }
        $values = array_map(static fn (Signal $signal) => $signal->value, $signals);
        $score = max(array_map(static fn (Signal $signal) => $signal->score(), $signals));
        DB::statement(<<<'SQL'
            INSERT INTO moderation_items (id, subject_type, subject_id, score, signals, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?::jsonb, 'waiting', now(), now())
            ON CONFLICT (subject_type, subject_id) WHERE status = 'waiting' DO UPDATE SET
              score = GREATEST(moderation_items.score, EXCLUDED.score), updated_at = now(),
              signals = (SELECT jsonb_agg(DISTINCT value) FROM jsonb_array_elements(moderation_items.signals || EXCLUDED.signals))
            SQL, [(string) Str::uuid7(), $type->value, $id, $score, json_encode($values)]);
    }

    /**
     * Le module qui possède ce type de contenu.
     *
     * @throws ApiException 404 si aucun module ne le connaît
     */
    public function subject(SubjectType $type): ModeratedSubject
    {
        foreach ($this->subjects as $subject) {
            if ($subject->type() === $type) {
                return $subject;
            }
        }
        throw new ApiException(ErrorCode::NotFound);
    }
}
