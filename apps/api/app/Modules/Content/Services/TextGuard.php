<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Contrôle les textes publics avant de les garder : coordonnées et mots de la liste (décision 21).
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Enums\Signal;
use App\Modules\Content\Enums\TermLevel;
use App\Modules\Content\Jobs\WarnContactAttempts;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class TextGuard
{
    /** @var array<string, TermLevel>|null mots actifs, lus une fois par appel */
    private ?array $terms = null;

    public function __construct(private readonly Settings $settings) {}

    /**
     * Contrôle plusieurs champs. Rend les raisons d'une vérification ; vide si tout va bien.
     *
     * @param  array<string, string|null>  $fields  nom du champ => texte
     * @return list<Signal>
     *
     * @throws ApiException 422 avec chaque champ à corriger
     */
    public function check(array $fields): array
    {
        $contact = $refused = $signals = [];
        foreach (array_filter($fields) as $field => $text) {
            if (ContactDetector::find($text) !== null) {
                $contact[$field] = ErrorCode::ContactNotAllowed->message();
            }
            $level = $this->level($text);
            if ($level === TermLevel::Refuse) {
                $refused[$field] = 'Un mot de ce texte n’est pas accepté.';
            } elseif ($level !== null) {
                $signals[] = $level === TermLevel::Hold ? Signal::Word : Signal::WordNoted;
            }
        }
        if ($contact !== []) {
            $this->countAttempt();
            throw new ApiException(ErrorCode::ContactNotAllowed, null, $contact);
        }
        if ($refused !== []) {
            throw new ApiException(ErrorCode::InvalidFields, null, $refused);
        }

        return array_values(array_unique($signals, SORT_REGULAR));
    }

    /** Le niveau le plus grave parmi les mots trouvés. */
    public function level(string $text): ?TermLevel
    {
        $this->terms ??= DB::table('blocked_terms')->where('is_active', true)->pluck('level', 'term')->map(static fn ($level) => TermLevel::from((string) $level))->all();
        $plain = ContactDetector::plain($text);
        $found = [];
        foreach ($this->terms as $term => $level) {
            // Mot entier : « con » ne bloque pas « concombre »
            if (preg_match('/(?<![\p{L}\d])'.preg_quote((string) $term, '/').'(?![\p{L}\d])/u', $plain) === 1) {
                $found[] = $level;
            }
        }
        foreach (TermLevel::cases() as $level) {
            if (in_array($level, $found, true)) {
                return $level;
            }
        }

        return null;
    }

    /** Compte l'essai sans garder le texte. Au seuil, l'équipe est prévenue. */
    private function countAttempt(): void
    {
        $userId = Auth::guard('user')->id();
        if ($userId === null) {
            return;
        }
        // Hors de la base : le refus annule tout ce que l'appel y a écrit
        Cache::add("contact-attempts:{$userId}", 0, now()->addDay());
        if (Cache::increment("contact-attempts:{$userId}") === $this->settings->int('contact_attempts_before_alert')) {
            WarnContactAttempts::dispatch((string) $userId)->beforeCommit();
        }
    }
}
