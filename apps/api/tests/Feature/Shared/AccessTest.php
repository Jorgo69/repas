<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Aucune adresse n'est ouverte par oubli : chaque route dit qui peut entrer.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/** Adresses ouvertes à tous, voulues ainsi. Une nouvelle route publique s'ajoute ici, en connaissance de cause. */
const OPEN = [
    'health', 'health/system', 'config', 'login-codes', 'sessions', 'search', 'showcase', 'orders', 'reports', 'help', 'help-requests', 'delivery-quotes', 'landmarks', 'landmark-misses', 'team/sessions',
    'sales/{slug}', 'sales/{slug}/image/{format}', 'shops/{slug}', 'shops/{slug}/followers', 'follows/confirm', 'follows/stop', 'sale-dishes/{id}/waiting-list',
    'categories', 'private-files/{id}/{size}', 'simulated-payments/{reference}',
];

it('demande une connexion partout, sauf sur les pages voulues', function (): void {
    $forgotten = [];
    foreach (Route::getRoutes() as $route) {
        $uri = str_replace('v1/', '', $route->uri());
        $guards = implode(' ', $route->gatherMiddleware());
        // Suivi et livraison : le lien secret fait office de clé
        $isSecretLink = preg_match('#^(tracking|courier)/\{token\}#', $uri) === 1 || str_starts_with($uri, 'webhooks/');
        if (str_starts_with($route->uri(), 'v1/') && ! str_contains($guards, 'auth:') && ! $isSecretLink && ! in_array($uri, OPEN, true)) {
            $forgotten[] = implode('|', $route->methods()).' '.$uri;
        }
        if (str_starts_with($uri, 'my-shop') && ! str_contains($guards, 'auth:user')) {
            $forgotten[] = "vendeuse : {$uri}";
        }
        if (str_starts_with($uri, 'team/') && $uri !== 'team/sessions' && ! str_contains($guards, 'auth:staff')) {
            $forgotten[] = "équipe : {$uri}";
        }
    }
    expect($forgotten)->toBe([]);
});

it('limite chaque adresse publique', function (): void {
    $free = [];
    foreach (Route::getRoutes() as $route) {
        $guards = implode(' ', $route->gatherMiddleware());
        if (str_starts_with($route->uri(), 'v1/') && ! str_contains($guards, 'auth:') && ! str_contains($guards, 'throttle:') && ! str_starts_with($route->uri(), 'v1/webhooks/')) {
            $free[] = $route->uri();
        }
    }
    expect($free)->toBe(['v1/health']);
});
