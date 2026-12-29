<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Donne à toutes les erreurs la même forme, sans jamais montrer un détail technique.
 */

declare(strict_types=1);

namespace App\Shared\Errors;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Context;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Traduit une exception en réponse JSON : { error: { code, message, fields, request_id } }. */
final class ErrorRenderer
{
    /** Choisit le code public d'une exception et écrit la réponse. */
    public function render(Throwable $exception): JsonResponse
    {
        if ($exception instanceof ApiException) {
            return $this->write($exception->error, $exception->getMessage(), $exception->fields);
        }
        if ($exception instanceof ValidationException) {
            // Une seule phrase par champ : la première suffit pour corriger
            return $this->write(ErrorCode::InvalidFields, null, array_map(static fn (array $phrases): string => (string) $phrases[0], $exception->errors()));
        }
        if ($exception instanceof AuthenticationException) {
            return $this->write(ErrorCode::SessionExpired);
        }
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        $response = $this->write(match ($status) {
            403 => ErrorCode::RoleRequired,
            404, 405 => ErrorCode::NotFound,
            429 => ErrorCode::SlowDown,
            default => ErrorCode::ServerError,
        });

        // Retry-After et les autres en-têtes utiles sont gardés
        return $exception instanceof HttpExceptionInterface ? $response->withHeaders($exception->getHeaders()) : $response;
    }

    /** @param  array<string, string>  $fields */
    private function write(ErrorCode $code, ?string $message = null, array $fields = []): JsonResponse
    {
        return new JsonResponse(['error' => [
            'code' => $code->value,
            'message' => $message ?? $code->message(),
            'fields' => (object) $fields,
            'request_id' => Context::get('request_id'),
        ]], $code->status());
    }
}
