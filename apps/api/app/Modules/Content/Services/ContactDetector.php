<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Trouve un numéro, un email ou un lien dans un texte, même déguisé : en lettres, coupé, en émojis, avec O pour 0. Mêmes cas que l'écran (tests/fixtures/contact-cases.json).
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use IntlChar;
use Normalizer;

final class ContactDetector
{
    /** Un numéro local ancien a 8 chiffres, un nouveau 10. */
    private const MIN_DIGITS = 8;

    private const WORDS = [
        'zero' => 0, 'un' => 1, 'une' => 1, 'deux' => 2, 'trois' => 3, 'quatre' => 4, 'cinq' => 5, 'six' => 6, 'sept' => 7, 'huit' => 8, 'neuf' => 9,
        'dix' => 10, 'onze' => 11, 'douze' => 12, 'treize' => 13, 'quatorze' => 14, 'quinze' => 15, 'seize' => 16,
        'vingt' => 20, 'vingts' => 20, 'trente' => 30, 'quarante' => 40, 'cinquante' => 50, 'soixante' => 60,
    ];

    private const LINKS = '~(https?://|www\.|wa\.me|whatsapp\.com|t\.me/|telegram\.(me|org)|m\.me/|messenger\.com|facebook\.com|fb\.(com|me)|instagram\.com|tiktok\.com|snapchat\.com)~u';

    /** Rend « phone », « email », « link », ou rien. */
    public static function find(string $text): ?string
    {
        $plain = self::plain($text);
        if (preg_match(self::LINKS, $plain) === 1) {
            return 'link';
        }
        if (self::hasEmail($plain)) {
            return 'email';
        }

        return self::longestRun(self::digits($plain)) >= self::MIN_DIGITS ? 'phone' : null;
    }

    /** Une seule écriture : minuscules sans accents, chiffres et émojis ramenés à 0-9, signes invisibles enlevés. */
    public static function plain(string $text): string
    {
        $text = Normalizer::normalize($text, Normalizer::FORM_KC) ?: $text;
        $text = (string) preg_replace('/[\x{FE0F}\x{20E3}\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $text);
        $text = (string) preg_replace_callback('/\p{Nd}/u', static fn (array $m): string => (string) IntlChar::charDigitValue($m[0]), $text);
        $text = mb_strtolower($text);

        return (string) preg_replace('/\p{Mn}/u', '', Normalizer::normalize($text, Normalizer::FORM_D) ?: $text);
    }

    /** Adresse email, même écrite « arobase » ou « (at) ». */
    private static function hasEmail(string $text): bool
    {
        $text = (string) preg_replace('/\s*[(\[]\s*(at|arobase)\s*[)\]]\s*|\s+arobase\s+/u', '@', $text);
        if (! str_contains($text, '@')) {
            return false;
        }
        $text = (string) preg_replace('/\s*[(\[]\s*(dot|point)\s*[)\]]\s*|\s+(dot|point)\s+/u', '.', $text);

        return preg_match('/[a-z0-9._%+-]+\s*@\s*[a-z0-9-]+(\s*\.\s*[a-z0-9-]+)*\s*\.\s*[a-z]{2,}/u', $text) === 1;
    }

    /** Enlève les nombres permis, puis écrit en chiffres ce qui était en lettres. */
    private static function digits(string $text): string
    {
        // Montant suivi de F ou CFA : permis s'il ressemble à un prix, pas à un numéro
        $text = (string) preg_replace_callback('/(\d(?:[\d\s.]*\d)?)\s*(f\s*cfa|fcfa|cfa|xof|francs?|frs?|f)\b/u', static function (array $m): string {
            $digits = (string) preg_replace('/\D/', '', $m[1]);

            return strlen($digits) <= 7 && $digits[0] !== '0' ? ' x ' : $m[0];
        }, $text);
        // Dates et heures vraies
        $text = (string) preg_replace_callback('~\b(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})\b~u', static fn (array $m): string => checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? ' x ' : $m[0], $text);
        $text = (string) preg_replace_callback('/\b(\d{1,2})\s*[h:]\s*(\d{2})\b/u', static fn (array $m): string => (int) $m[1] <= 23 && (int) $m[2] <= 59 ? ' x ' : $m[0], $text);
        // Prix sans unité, « 500 1000 1500 » : toute la suite est faite de nombres ronds
        $text = (string) preg_replace_callback('~\d+(?:[\s,;/.\-]+\d+)*~u', static function (array $m): string {
            $numbers = preg_split('/\D+/', $m[0]) ?: [];
            $round = array_filter($numbers, static fn (string $n): bool => preg_match('/^[1-9]\d{2,4}$/', $n) === 1 && (int) $n % 50 === 0);

            return count($round) === count($numbers) ? ' x ' : $m[0];
        }, $text);
        $text = self::wordsToDigits($text);
        // « II » seul entre deux nombres
        $text = (string) preg_replace_callback('/(?<=\d[\s.\-])[oil]{2}(?=[\s.\-]\d)/u', static fn (array $m): string => strtr($m[0], ['o' => '0', 'i' => '1', 'l' => '1']), $text);
        do {
            $before = $text;
            // O pour 0, I ou l pour 1, collés à un chiffre
            $text = (string) preg_replace_callback('/(?<=\d)[oil](?![a-z])|(?<![a-z])[oil](?=\d)/u', static fn (array $m): string => $m[0] === 'o' ? '0' : '1', $text);
        } while ($text !== $before);

        return $text;
    }

    /** « quatre-vingt-dix-sept » devient 97. */
    private static function wordsToDigits(string $text): string
    {
        $word = implode('|', array_keys(self::WORDS));

        return (string) preg_replace_callback('/\b(?:'.$word.')(?:[\s,\-]+(?:et[\s\-]+)?(?:'.$word.'))*\b/u', static function (array $m): string {
            preg_match_all('/[a-z]+/', $m[0], $found);

            return ' '.self::compose(array_values(array_map(static fn (string $w): int => self::WORDS[$w], array_filter($found[0], static fn (string $w): bool => isset(self::WORDS[$w]))))).' ';
        }, $text);
    }

    /**
     * Assemble les nombres à la française, puis les écrit l'un après l'autre.
     *
     * @param  list<int>  $values
     */
    private static function compose(array $values): string
    {
        $out = [];
        while ($values !== []) {
            $value = self::take($values);
            // quatre-vingt(s)
            if ($value === 4 && ($values[0] ?? null) === 20) {
                array_shift($values);
                $value = 80;
            }
            $next = $values[0] ?? 0;
            if (in_array($value, [60, 80], true) && $next >= 1 && $next <= 16) {
                $value += self::take($values);
            } elseif (in_array($value, [20, 30, 40, 50], true) && $next >= 1 && $next <= 9) {
                $value += self::take($values);
            }
            $out[] = $value;
        }

        return implode(' ', $out);
    }

    /**
     * Prend le premier nombre, « dix-sept » compris.
     *
     * @param  list<int>  $values
     */
    private static function take(array &$values): int
    {
        $value = (int) array_shift($values);
        if ($value === 10 && isset($values[0]) && $values[0] >= 7 && $values[0] <= 9) {
            $value += (int) array_shift($values);
        }

        return $value;
    }

    /** Plus longue suite de chiffres, coupés au plus par trois signes qui ne sont pas des lettres. */
    private static function longestRun(string $text): int
    {
        preg_match_all('/\d(?:[^\p{L}\d\n]{0,3}\d)*/u', $text, $matches);

        return max([0, ...array_map(static fn (string $run): int => (int) preg_match_all('/\d/', $run), $matches[0])]);
    }
}
