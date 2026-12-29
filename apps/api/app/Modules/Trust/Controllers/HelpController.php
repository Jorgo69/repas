<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:53
 *
 * @ Description: « Besoin d'aide » : une question, un délai annoncé, une réponse de l'équipe.
 */

declare(strict_types=1);

namespace App\Modules\Trust\Controllers;

use App\Modules\Identity\Services\Contact;
use App\Modules\Messages\Services\Messenger;
use App\Modules\Orders\Services\TrackingLink;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HelpController
{
    /**
     * Délai de réponse annoncé.
     *
     * @response array{answer_hours: int}
     */
    public function show(Settings $settings): JsonResponse
    {
        return new JsonResponse(['answer_hours' => $settings->int('help_answer_hours')]);
    }

    /**
     * Demande de l'aide, avec ou sans compte.
     *
     * @status 201
     *
     * @response array{answer_hours: int}
     */
    public function store(Request $request, Settings $settings, TrackingLink $links): JsonResponse
    {
        $data = $request->validate(['message' => 'required|string|min:5|max:1000', 'contact' => 'nullable|required_without:tracking_token|string|max:120', 'tracking_token' => 'nullable|string|max:100']);
        $order = isset($data['tracking_token']) ? $links->find($data['tracking_token']) : null;
        $contact = isset($data['contact']) ? Contact::parse($data['contact'], 'contact')->value : (string) ($order?->customer_email ?: $order?->customer_phone);
        $hours = $settings->int('help_answer_hours');
        DB::table('help_requests')->insert(['id' => (string) Str::uuid7(), 'order_id' => $order?->id, 'user_id' => Auth::guard('user')->id(), 'contact' => $contact, 'message' => trim($data['message']), 'answer_before' => now()->addHours($hours), 'created_at' => now(), 'updated_at' => now()]);

        return new JsonResponse(['answer_hours' => $hours], 201);
    }

    /**
     * Demandes : sans réponse d'abord, la plus en retard en haut.
     *
     * @response array{data: list<array{id: string, message: string, contact: string, order_reference: string|null, answer_before: string, is_late: bool, answer: string|null, answered_at: string|null, created_at: string}>}
     */
    public function index(): JsonResponse
    {
        $at = static fn (string $date): string => CarbonImmutable::parse($date)->toIso8601ZuluString();
        $rows = DB::table('help_requests')->leftJoin('orders', 'orders.id', '=', 'order_id')->orderByRaw('answered_at IS NOT NULL')->orderByRaw('CASE WHEN answered_at IS NULL THEN extract(epoch FROM answer_before) ELSE -extract(epoch FROM answered_at) END')->limit(100)->get(['help_requests.*', 'orders.reference']);

        return new JsonResponse(['data' => $rows->map(static fn ($row): array => [
            'id' => $row->id, 'message' => $row->message, 'contact' => $row->contact, 'order_reference' => $row->reference, 'answer_before' => $at($row->answer_before), 'is_late' => $row->answered_at === null && CarbonImmutable::parse($row->answer_before)->isPast(),
            'answer' => $row->answer, 'answered_at' => $row->answered_at === null ? null : $at($row->answered_at), 'created_at' => $at($row->created_at),
        ])->all()]);
    }

    /**
     * Répond. La réponse part par email, ou par SMS.
     *
     * @response array{saved: true}
     */
    public function answer(Request $request, Messenger $messenger, string $id): JsonResponse
    {
        $answer = trim($request->validate(['answer' => 'required|string|min:3|max:1000'])['answer']);
        $row = DB::table('help_requests')->where('id', $id)->lockForUpdate()->first() ?? throw new ApiException(ErrorCode::NotFound);
        if ($row->answered_at !== null) {
            throw new ApiException(ErrorCode::AlreadyTaken, 'Un collègue a déjà répondu.');
        }
        DB::table('help_requests')->where('id', $id)->update(['answer' => $answer, 'answered_at' => now(), 'staff_id' => Auth::guard('staff')->id(), 'updated_at' => now()]);
        $messenger->send($row->contact, 'help_answer', ['answer' => $answer], $id);

        return new JsonResponse(['saved' => true]);
    }
}
