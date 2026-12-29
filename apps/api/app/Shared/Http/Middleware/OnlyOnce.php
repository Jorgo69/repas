<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Une action envoyée deux fois n'agit qu'une fois : même Idempotency-Key, même réponse (décision 19).
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Http\SessionCookie;
use App\Shared\Settings\Settings;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ouvre une transaction autour de l'action : l'action et le souvenir de sa réponse s'écrivent ensemble, ou pas du tout.
 * Une coupure entre les deux ne peut donc pas provoquer un double envoi.
 */
final class OnlyOnce
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws ApiException 400 sans clé, 409 si la clé a servi pour un autre contenu
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $request->is('v1/webhooks/*')) {
            return $next($request);
        }
        $key = (string) $request->header('Idempotency-Key');
        if (! Str::isUuid($key)) {
            throw new ApiException(ErrorCode::MissingIdempotencyKey);
        }
        // La clé appartient à l'appareil et à la session : elle ne montre jamais la réponse d'un autre
        $where = ['device_id' => Context::get('device_id'), 'owner' => SessionCookie::fingerprint($request), 'key' => $key];

        DB::beginTransaction();
        try {
            // Deux envois au même instant : le second attend ici la fin du premier
            DB::select('select pg_advisory_xact_lock(hashtextextended(?, 0))', [implode('|', $where)]);
            $known = DB::table('request_keys')->where($where)->where('expires_at', '>', now())->first();
            if ($known !== null) {
                DB::rollBack();

                return $this->replay((string) $known->request_hash, $request, (string) $known->response);
            }
            $response = $next($request);
            // Une panne ou un refus ne laisse rien : ce qui était écrit avant l'erreur s'efface, et le nouvel essai repart de zéro
            if ($response->getStatusCode() >= 400) {
                DB::rollBack();

                return $response;
            }
            // Seule une réussite est retenue
            if ($response instanceof JsonResponse) {
                $this->remember($where, $request, $response);
            }
            DB::commit();

            return $response;
        } catch (\Throwable $error) {
            DB::rollBack();
            throw $error;
        }
    }

    /** Rend la réponse déjà donnée, si le contenu envoyé est bien le même. */
    private function replay(string $hash, Request $request, string $stored): JsonResponse
    {
        if (! hash_equals($hash, $this->hash($request))) {
            throw new ApiException(ErrorCode::KeyReused);
        }
        /** @var array{status: int, body: string, cookies: list<string>} $answer */
        $answer = json_decode(Crypt::decryptString($stored), true);
        $response = JsonResponse::fromJsonString($answer['body'], $answer['status']);
        foreach ($answer['cookies'] as $cookie) {
            $response->headers->setCookie(Cookie::fromString($cookie));
        }
        $response->headers->set('X-Replayed', '1');

        return $response;
    }

    /** @param  array<string, mixed>  $where */
    private function remember(array $where, Request $request, JsonResponse $response): void
    {
        // Chiffré : une réponse peut contenir un lien de suivi ou une session
        $answer = json_encode(['status' => $response->getStatusCode(), 'body' => $response->getContent(), 'cookies' => array_map('strval', $response->headers->getCookies())]);
        DB::table('request_keys')->upsert([...$where,
            'request_hash' => $this->hash($request),
            'response' => Crypt::encryptString((string) $answer),
            'expires_at' => now()->addHours($this->settings->int('request_key_hours')),
        ], ['device_id', 'owner', 'key'], ['request_hash', 'response', 'expires_at']);
    }

    /** Empreinte de l'action voulue : méthode, adresse, contenu et fichiers. */
    private function hash(Request $request): string
    {
        $files = array_map(static fn ($file) => is_array($file) ? count($file) : hash_file('sha256', $file->getRealPath()), $request->allFiles());

        return hash('sha256', $request->method().'|'.$request->path().'|'.json_encode($request->input()).'|'.json_encode($files));
    }
}
