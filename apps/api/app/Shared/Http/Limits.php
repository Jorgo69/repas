<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Limites d'appels des routes sensibles (API design, partie 10). S'utilisent avec le middleware « throttle:nom ».
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

final class Limits
{
    /** Déclare toutes les limites. Un appareil pouvant mentir, chacune compte aussi autrement. */
    public static function register(): void
    {
        RateLimiter::for('public', static fn (Request $r) => Limit::perMinute(120)->by('ip:'.$r->ip()));
        RateLimiter::for('login-code', static fn (Request $r) => [
            Limit::perMinutes(15, 3)->by('contact:'.mb_strtolower(trim($r->string('contact')->toString()))),
            Limit::perHour(10)->by('device:'.self::device($r)),
            Limit::perHour(30)->by('ip:'.$r->ip()),
        ]);
        RateLimiter::for('team-login', static fn (Request $r) => [
            Limit::perMinutes(15, 10)->by('account:'.mb_strtolower($r->string('email')->toString())),
            Limit::perMinutes(15, 30)->by('ip:'.$r->ip()),
        ]);
        RateLimiter::for('order', static fn (Request $r) => [
            Limit::perHour(10)->by('device:'.self::device($r)),
            Limit::perHour(5)->by('phone:'.preg_replace('/\D/', '', $r->string('customer.phone')->toString())),
        ]);
        RateLimiter::for('payment', static fn (Request $r) => Limit::perMinutes(10, 5)->by('order:'.$r->route('token')));
        RateLimiter::for('payment-check', static fn (Request $r) => Limit::perMinute(30)->by('order:'.$r->route('token')));
        RateLimiter::for('upload', static fn (Request $r) => Limit::perHour(20)->by('user:'.(Auth::id() ?? self::device($r))));
        RateLimiter::for('withdrawal', static fn (Request $r) => Limit::perHour(10)->by('user:'.Auth::id()));
        RateLimiter::for('payout-account', static fn (Request $r) => Limit::perDay(2)->by('user:'.Auth::id()));
        RateLimiter::for('help', static fn (Request $r) => Limit::perDay(5)->by('help:'.($r->route('token') ?? self::device($r))));
        RateLimiter::for('landmark-miss', static fn (Request $r) => [Limit::perHour(20)->by('device:'.self::device($r)), Limit::perHour(100)->by('ip:'.$r->ip())]);
        RateLimiter::for('report', static fn (Request $r) => Limit::perDay(10)->by('device:'.self::device($r)));
        RateLimiter::for('follow', static fn (Request $r) => [Limit::perHour(10)->by('device:'.self::device($r)), Limit::perHour(60)->by('ip:'.$r->ip()), Limit::perHour(5)->by('email:'.mb_strtolower(trim($r->string('email')->toString())))]);
        // Chaque saisie peut envoyer un SMS à un inconnu
        RateLimiter::for('private-order', static fn (Request $r) => [Limit::perHour(30)->by('user:'.Auth::id()), Limit::perHour(5)->by('phone:'.preg_replace('/\D/', '', $r->string('customer.phone')->toString()))]);
    }

    /** Identifiant de l'appareil qui appelle. */
    private static function device(Request $request): string
    {
        return (string) $request->header('X-Device-Id');
    }
}
