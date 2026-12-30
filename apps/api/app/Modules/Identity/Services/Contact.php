<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Lit un contact tapé par une personne : un email, ou un numéro du Bénin par défaut.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 14:30
 */

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Shared\Errors\ApiException;
use Propaganistas\LaravelPhone\PhoneNumber;

final readonly class Contact
{
    private function __construct(public string $value, public bool $isEmail) {}

    /**
     * Nettoie et vérifie un contact.
     *
     * @throws ApiException si ce n'est ni un email ni un numéro valable
     */
    public static function parse(string $text, string $field = 'contact'): self
    {
        $text = trim($text);
        if (str_contains($text, '@')) {
            $email = mb_strtolower($text);

            return filter_var($email, FILTER_VALIDATE_EMAIL) ? new self($email, true) : throw ApiException::field($field, 'Cet email n’est pas valable.');
        }
        // La librairie change les lettres en chiffres, comme un vieux clavier : le message partirait chez quelqu'un d'autre
        $isWritten = preg_match('/^\+?[0-9\s().-]+$/', $text) === 1;
        $phone = new PhoneNumber($text, 'BJ');

        if (! $isWritten || ! $phone->isValid()) {
            throw ApiException::field($field, 'Ce numéro n’est pas valable. Exemple : 01 97 00 00 00.');
        }

        // Mobile Money paie au Bénin, et un SMS vers l'étranger coûte plus cher
        return $phone->isOfCountry('BJ') ? new self($phone->formatE164(), false) : throw ApiException::field($field, 'Donnez un numéro du Bénin. Exemple : 01 97 00 00 00.');
    }
}
