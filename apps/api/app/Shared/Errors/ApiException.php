<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Erreur prévue, montrée à la personne : un code, une phrase et parfois les champs à corriger.
 */

declare(strict_types=1);

namespace App\Shared\Errors;

use RuntimeException;

final class ApiException extends RuntimeException
{
    /** @param  array<string, string>  $fields  phrase par champ à corriger */
    public function __construct(public readonly ErrorCode $error, ?string $message = null, public readonly array $fields = [])
    {
        parent::__construct($message ?? $error->message());
    }

    /** Erreur sur un seul champ. */
    public static function field(string $field, string $message, ErrorCode $error = ErrorCode::InvalidFields): self
    {
        return new self($error, $message, [$field => $message]);
    }
}
