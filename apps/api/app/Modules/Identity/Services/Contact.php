<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Lit un contact tapé par une personne : un email, ou un numéro du Bénin par défaut.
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
        $phone = new PhoneNumber($text, 'BJ');

        return $phone->isValid() ? new self($phone->formatE164(), false) : throw ApiException::field($field, 'Ce numéro n’est pas valable. Exemple : 01 97 00 00 00.');
    }
}
