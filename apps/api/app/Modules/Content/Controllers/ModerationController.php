<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Back-office : contenus à vérifier et mots interdits.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

namespace App\Modules\Content\Controllers;

use App\Modules\Content\Commands\DecideModeration;
use App\Modules\Content\Enums\TermLevel;
use App\Modules\Content\Queries\ListModeration;
use App\Modules\Content\Services\ContactDetector;
use App\Modules\Content\Services\TextGuard;
use App\Shared\Audit\Audit;
use App\Shared\Bus\CommandBus;
use App\Shared\Bus\QueryBus;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class ModerationController
{
    /**
     * Contenus à vérifier.
     *
     * @response array{total: int, data: list<array{id: string, type: 'shop'|'dish'|'file'|'rating'|'person', subject_id: string, signals: list<string>, at: string, title: string, text: string|null, photo: string|null, reports: list<array{reason: string, comment: string|null}>}>}
     */
    public function index(QueryBus $queries): JsonResponse
    {
        return new JsonResponse($queries->dispatch(new ListModeration));
    }

    /**
     * Accepte ou retire. La raison est montrée à l'auteur.
     *
     * @response array{saved: true}
     */
    public function decide(Request $request, CommandBus $commands, string $id): JsonResponse
    {
        $data = $request->validate(['decision' => 'required|in:accept,remove', 'reason' => 'required_if:decision,remove|nullable|string|min:3|max:200']);
        $commands->dispatch(new DecideModeration($id, $data['decision'] === 'accept', $data['reason'] ?? null, (string) $request->user('staff')?->getAuthIdentifier()));

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Mots interdits.
     *
     * @response array{data: list<array{id: string, term: string, language: string|null, level: 'refuse'|'hold'|'note', is_active: bool}>}
     */
    public function terms(): JsonResponse
    {
        return new JsonResponse(['data' => DB::table('blocked_terms')->orderBy('term')->get(['id', 'term', 'language', 'level', 'is_active'])->all()]);
    }

    /**
     * Ajoute un mot.
     *
     * @status 201
     *
     * @response array{saved: true}
     */
    public function addTerm(Request $request, Audit $audit): JsonResponse
    {
        $data = $request->validate(['term' => 'required|string|min:2|max:60', 'language' => 'nullable|string|max:20', 'level' => ['required', Rule::enum(TermLevel::class)]]);
        // Gardé sans accents ni majuscules, comme les textes seront lus
        $term = trim(ContactDetector::plain($data['term']));
        $added = DB::table('blocked_terms')->insertOrIgnore(['id' => $id = (string) Str::uuid7(), 'term' => $term, 'language' => $data['language'] ?? null, 'level' => $data['level'], 'is_active' => true, 'staff_id' => $request->user('staff')?->getAuthIdentifier(), 'created_at' => now(), 'updated_at' => now()]);
        if ($added === 0) {
            throw ApiException::field('term', 'Ce mot est déjà dans la liste.', ErrorCode::AlreadyExists);
        }
        $audit->record('term.added', 'blocked_term', $id, ['mot' => $term, 'niveau' => $data['level']]);

        return new JsonResponse(['saved' => true], 201);
    }

    /**
     * Change le niveau d'un mot, ou l'arrête.
     *
     * @response array{saved: true}
     */
    public function updateTerm(Request $request, Audit $audit, string $id): JsonResponse
    {
        $data = $request->validate(['level' => [Rule::enum(TermLevel::class)], 'is_active' => 'boolean']);
        if (DB::table('blocked_terms')->where('id', $id)->update([...$data, 'updated_at' => now()]) === 0) {
            throw new ApiException(ErrorCode::NotFound);
        }
        $audit->record('term.changed', 'blocked_term', $id, $data);

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Essaie un texte, sans rien garder.
     *
     * @response array{contact: 'phone'|'email'|'link'|null, level: 'refuse'|'hold'|'note'|null}
     */
    public function testText(Request $request, TextGuard $guard): JsonResponse
    {
        $text = $request->validate(['text' => 'required|string|max:1000'])['text'];

        return new JsonResponse(['contact' => ContactDetector::find($text), 'level' => $guard->level($text)?->value]);
    }
}
