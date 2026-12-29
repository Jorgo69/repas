<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Analyse une photo, puis la publie, la refuse ou la fait vérifier par l'équipe (décision 21).
 */

declare(strict_types=1);

namespace App\Modules\Content\Jobs;

use App\Modules\Content\Contracts\ImageAnalysis;
use App\Modules\Content\Enums\ReviewState;
use App\Modules\Content\Enums\Signal;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\ContactDetector;
use App\Modules\Content\Services\ImageFindings;
use App\Modules\Content\Services\Moderation;
use App\Modules\Content\Services\Photos;
use App\Shared\Settings\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class CheckPhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 80;

    /** @var list<int> attente en secondes avant chaque nouvel essai */
    public array $backoff = [5, 30, 120];

    /** Points différents, sur 64, entre deux copies d'une même photo. */
    private const NEAR = 4;

    public function __construct(private readonly string $fileId) {}

    /** Une tâche relancée reprend sans rien faire deux fois. */
    public function handle(ImageAnalysis $analysis, Photos $photos, Moderation $moderation, Settings $settings): void
    {
        $file = $this->waiting();
        $source = $file === null ? null : $photos->source($file);
        if ($file === null || $source === null) {
            return;
        }
        $photos->prepareSizes($file, $source);
        $found = $analysis->look($source);

        // Un numéro bien lisible ou un QR code : la vendeuse peut corriger tout de suite
        if ($found->codes !== [] || ContactDetector::find($found->text) !== null) {
            $photos->refuse($file, $found->codes !== [] ? 'Cette photo contient un QR code. Reprenez-la sans.' : 'Cette photo contient un numéro ou un lien. Reprenez-la sans.');

            return;
        }
        $signals = $this->doubts($file, $found, $settings->int('nudity_hold_score'));
        if ($signals === []) {
            $photos->publish($file);

            return;
        }
        $this->hold($file, $signals, $moderation);
    }

    /** L'analyse ne répond pas : une personne regarde, la photo n'est pas perdue. */
    public function failed(): void
    {
        $file = $this->waiting();
        if ($file !== null) {
            $this->hold($file, [Signal::AnalysisFailed], app(Moderation::class));
        }
    }

    /**
     * Ce qui demande l'avis de l'équipe.
     *
     * @return list<Signal>
     */
    private function doubts(StoredFile $file, ImageFindings $found, int $limit): array
    {
        return array_values(array_filter([
            ContactDetector::find($found->doubtful) === null ? null : Signal::Contact,
            $found->nudity < $limit ? null : Signal::Nudity,
            $this->isCopy($file) ? Signal::Duplicate : null,
        ]));
    }

    /** Déjà utilisée par quelqu'un d'autre, ou déjà refusée. */
    private function isCopy(StoredFile $file): bool
    {
        return $file->fingerprint !== null && StoredFile::query()->whereKeyNot($file->id)->whereNotNull('fingerprint')
            ->whereRaw('bit_count((fingerprint # ?)::bit(64)) <= ?', [$file->fingerprint, self::NEAR])
            ->where(static fn ($q) => $q->where('user_id', 'is distinct from', $file->user_id)->orWhere('review_state', ReviewState::Refused))
            ->exists();
    }

    /** @param  list<Signal>  $signals */
    private function hold(StoredFile $file, array $signals, Moderation $moderation): void
    {
        DB::transaction(function () use ($file, $signals, $moderation): void {
            $file->update(['review_state' => ReviewState::Held]);
            $moderation->flag(SubjectType::File, $file->id, $signals);
        });
    }

    private function waiting(): ?StoredFile
    {
        return StoredFile::query()->where('review_state', ReviewState::Checking)->find($this->fileId);
    }
}
