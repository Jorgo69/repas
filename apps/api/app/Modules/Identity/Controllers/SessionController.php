<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Connexion d'une personne : code reçu, session, nom.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Commands\OpenSession;
use App\Modules\Identity\Commands\SendLoginCode;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\Sessions;
use App\Shared\Bus\CommandBus;
use App\Shared\Http\SessionCookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SessionController
{
    public function __construct(private readonly CommandBus $bus) {}

    /**
     * Envoie un code.
     *
     * @status 202
     *
     * @response array{sent: true}
     */
    public function code(Request $request): JsonResponse
    {
        $data = $request->validate(['contact' => 'required|string|max:120']);
        $this->bus->dispatch(new SendLoginCode($data['contact'], (string) $request->header('X-Device-Id')));

        return new JsonResponse(['sent' => true], 202);
    }

    /**
     * Ouvre une session avec le code. Le jeton voyage dans un cookie, jamais dans la réponse.
     *
     * @status 201
     *
     * @response array{id: string, name: string|null, phone: string|null, email: string|null}
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['contact' => 'required|string|max:120', 'code' => 'required|digits:6']);
        /** @var array{token: string, user: User} $opened */
        $opened = $this->bus->dispatch(new OpenSession($data['contact'], $data['code'], (string) $request->header('X-Device-Id')));

        return (new JsonResponse($this->person($opened['user']), 201))->withCookie(SessionCookie::make(SessionCookie::USER, $opened['token'], Sessions::DAYS['user']));
    }

    /**
     * La personne connectée.
     *
     * @response array{id: string, name: string|null, phone: string|null, email: string|null}
     */
    public function show(Request $request): JsonResponse
    {
        return new JsonResponse($this->person($this->user($request)));
    }

    /**
     * Change son nom.
     *
     * @response array{id: string, name: string|null, phone: string|null, email: string|null}
     */
    public function update(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $user->update($request->validate(['name' => 'required|string|min:2|max:80']));

        return new JsonResponse($this->person($user));
    }

    /**
     * Ferme la session.
     *
     * @response array{closed: true}
     */
    public function destroy(Request $request, Sessions $sessions): JsonResponse
    {
        $sessions->close(SessionCookie::read($request, SessionCookie::USER));

        return (new JsonResponse(['closed' => true]))->withCookie(SessionCookie::make(SessionCookie::USER, '', 0));
    }

    /** Personne de la session en cours. */
    private function user(Request $request): User
    {
        /** @var User */
        return $request->user('user');
    }

    /** @return array{id: string, name: string|null, phone: string|null, email: string|null} */
    private function person(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'email' => $user->email];
    }
}
