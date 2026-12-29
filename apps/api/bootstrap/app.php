<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:03
 *
 * @ Description: Amorçage de l'API : routes sous /v1, réponses en JSON seulement, aucune page web.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 21:32
 */

declare(strict_types=1);

use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorRenderer;
use App\Shared\Http\Middleware\IdentifyCall;
use App\Shared\Http\Middleware\OnlyOnce;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Qui appelle, puis « une seule fois » : avant les limites et la connexion
        $middleware->api(prepend: [IdentifyCall::class, OnlyOnce::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, OnlyOnce::class);
        $middleware->prependToPriorityList(OnlyOnce::class, IdentifyCall::class);
        // Aucune page de connexion ici : un visiteur inconnu reçoit 401, jamais une redirection
        $middleware->redirectGuestsTo(static fn (): ?string => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Une erreur prévue n'est pas un incident
        $exceptions->dontReport(ApiException::class);
        $exceptions->render(static fn (Throwable $error) => (new ErrorRenderer)->render($error));
    })->create();
