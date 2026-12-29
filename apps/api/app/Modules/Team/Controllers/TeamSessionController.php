<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Connexion au back-office.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

namespace App\Modules\Team\Controllers;

use App\Modules\Identity\Services\Sessions;
use App\Modules\Team\Commands\OpenTeamSession;
use App\Modules\Team\Models\StaffMember;
use App\Modules\Team\Services\TodoList;
use App\Shared\Bus\CommandBus;
use App\Shared\Http\SessionCookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TeamSessionController
{
    /**
     * Mot de passe, puis code. « step » dit ce qu'il manque.
     *
     * @response array{step: 'open'|'code'|'setup', secret: string|null, uri: string|null}
     */
    public function store(Request $request, CommandBus $bus): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email|max:120', 'password' => 'required|string|max:200', 'code' => 'nullable|digits:6']);
        /** @var array{step: string, token?: string, secret?: string, uri?: string} $result */
        $result = $bus->dispatch(new OpenTeamSession($data['email'], $data['password'], $data['code'] ?? null));
        $response = new JsonResponse(['step' => $result['step'], 'secret' => $result['secret'] ?? null, 'uri' => $result['uri'] ?? null]);

        return isset($result['token']) ? $response->withCookie(SessionCookie::make(SessionCookie::STAFF, $result['token'], Sessions::DAYS['staff'])) : $response;
    }

    /**
     * Le membre connecté.
     *
     * @response array{id: string, name: string, email: string, roles: list<string>}
     */
    public function show(Request $request): JsonResponse
    {
        /** @var StaffMember $staff */
        $staff = $request->user('staff');

        return new JsonResponse(['id' => $staff->id, 'name' => $staff->name, 'email' => $staff->email, 'roles' => $staff->roles()]);
    }

    /**
     * Ce qui attend ce membre, le plus urgent en haut.
     *
     * @response array{data: list<array{key: string, label: string, path: string, count: int, oldest: string|null}>}
     */
    public function todo(Request $request, TodoList $list): JsonResponse
    {
        /** @var StaffMember $staff */
        $staff = $request->user('staff');

        return new JsonResponse(['data' => $list->for($staff)]);
    }

    /**
     * Ferme la session.
     *
     * @response array{closed: true}
     */
    public function destroy(Request $request, Sessions $sessions): JsonResponse
    {
        $sessions->close(SessionCookie::read($request, SessionCookie::STAFF));

        return (new JsonResponse(['closed' => true]))->withCookie(SessionCookie::make(SessionCookie::STAFF, '', 0));
    }
}
