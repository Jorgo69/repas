<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Réservé à l'administrateur : réglages, membres de l'équipe et traces.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

namespace App\Modules\Team\Controllers;

use App\Modules\Team\Commands\ChangeSetting;
use App\Modules\Team\Commands\SaveStaffMember;
use App\Modules\Team\Enums\Role;
use App\Modules\Team\Models\StaffMember;
use App\Modules\Team\Queries\ListSettings;
use App\Shared\Bus\CommandBus;
use App\Shared\Bus\QueryBus;
use Carbon\CarbonImmutable as Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class AdministrationController
{
    public function __construct(private readonly CommandBus $commands) {}

    /**
     * Réglages et historique.
     *
     * @response array{data: list<array{key: string, group: string, label: string, unit: string, type: 'number'|'text', default: string, value: string, history: list<array{value: string, from: string, reason: string|null, by: string|null}>}>}
     */
    public function settings(QueryBus $queries): JsonResponse
    {
        return new JsonResponse(['data' => $queries->dispatch(new ListSettings)]);
    }

    /**
     * Ajoute une valeur ; l'ancienne reste visible.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function changeSetting(Request $request): JsonResponse
    {
        $data = $request->validate(['key' => 'required|string', 'value' => 'required|max:60', 'from' => 'nullable|date', 'reason' => 'required|string|min:3|max:200']);
        $this->commands->dispatch(new ChangeSetting($data['key'], (string) $data['value'], $data['from'] ?? null, $data['reason'], (string) $request->user('staff')?->getAuthIdentifier()));

        return new JsonResponse(['saved' => true], 201);
    }

    /**
     * Membres de l'équipe.
     *
     * @response array{data: list<array{id: string, name: string, email: string, status: string, roles: list<string>, has_code: bool}>}
     */
    public function staff(): JsonResponse
    {
        return new JsonResponse(['data' => StaffMember::query()->orderBy('name')->get()->map(fn (StaffMember $staff) => $this->member($staff))->all()]);
    }

    /**
     * Ajoute un membre.
     *
     * @status 201
     *
     * @response array{id: string, name: string, email: string, status: string, roles: list<string>, has_code: bool}
     */
    public function addStaff(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'required|email|max:120|unique:staff_members,email',
            'password' => ['required', Password::min(12)], 'roles' => 'required|array|min:1', 'roles.*' => Rule::enum(Role::class),
        ]);

        return new JsonResponse($this->save($request, null, $data), 201);
    }

    /**
     * Change un membre.
     *
     * @response array{id: string, name: string, email: string, status: string, roles: list<string>, has_code: bool}
     */
    public function updateStaff(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'name' => 'string|max:80', 'password' => [Password::min(12)], 'status' => 'in:active,disabled',
            'reset_code' => 'boolean', 'roles' => 'array|min:1', 'roles.*' => Rule::enum(Role::class),
        ]);

        return new JsonResponse($this->save($request, $id, $data));
    }

    /**
     * Traces, les plus récentes d'abord.
     *
     * @response array{data: list<array{id: string, action: string, subject_type: string, subject_id: string|null, details: string, by: string|null, at: string}>, next: string|null}
     */
    public function auditLogs(Request $request): JsonResponse
    {
        $data = $request->validate(['after' => 'nullable|uuid', 'action' => 'nullable|string|max:60']);
        // UUID v7 : l'ordre des identifiants est l'ordre du temps
        $rows = DB::table('audit_logs')->leftJoin('staff_members', 'staff_members.id', '=', 'staff_id')
            ->when($data['after'] ?? null, static fn ($q, $after) => $q->where('audit_logs.id', '<', $after))
            ->when($data['action'] ?? null, static fn ($q, $action) => $q->where('action', $action))
            ->orderByDesc('audit_logs.id')->limit(21)->get(['audit_logs.*', 'staff_members.name as by']);

        return new JsonResponse([
            'data' => $rows->take(20)->map(static fn ($row): array => ['id' => $row->id, 'action' => $row->action, 'subject_type' => $row->subject_type, 'subject_id' => $row->subject_id, 'details' => (string) $row->details, 'by' => $row->by, 'at' => Carbon::parse($row->created_at)->toIso8601ZuluString()])->all(),
            'next' => $rows->count() > 20 ? $rows[19]->id ?? null : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function save(Request $request, ?string $id, array $data): array
    {
        /** @var array{name?: string} $values */
        $values = Arr::except($data, 'roles');
        /** @var StaffMember $staff */
        $staff = $this->commands->dispatch(new SaveStaffMember($id, $values, $data['roles'] ?? null, (string) $request->user('staff')?->getAuthIdentifier()));

        return $this->member($staff);
    }

    /** @return array<string, mixed> */
    private function member(StaffMember $staff): array
    {
        return ['id' => $staff->id, 'name' => $staff->name, 'email' => $staff->email, 'status' => $staff->status, 'roles' => $staff->roles(), 'has_code' => $staff->totp_confirmed_at !== null];
    }
}
