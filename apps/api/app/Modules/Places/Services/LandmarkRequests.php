<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: La file des lieux qui manquent : noter une recherche, recevoir une proposition, décider.
 */

declare(strict_types=1);

namespace App\Modules\Places\Services;

use App\Modules\Places\Models\Landmark;
use App\Modules\Places\Models\LandmarkRequest;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class LandmarkRequests
{
    /** Au-delà, l'équipe doit d'abord répondre. */
    private const MAX_OPEN = 10;

    public function __construct(private readonly LandmarkSearch $search) {}

    /** Note un lieu cherché sans résultat. Rend faux si le texte n'est pas un lieu à garder. */
    public function miss(string $text): bool
    {
        $name = trim($text);
        $key = Landmark::searchable($name);
        // Un numéro ou un email tapé par erreur ne doit pas finir dans une liste
        if (mb_strlen($name) < 4 || str_contains($name, '@') || preg_match_all('/\d/', $name) > 4 || $key === '' || $this->search->exact($name, null)->isNotEmpty()) {
            return false;
        }
        $row = ['id' => (string) Str::uuid7(), 'name' => $name, 'search_name' => mb_substr($key, 0, 100), 'created_at' => now(), 'updated_at' => now()];
        // Un lieu déjà écarté reste écarté : seul le compteur bouge
        DB::statement('insert into landmark_requests (id, name, search_name, created_at, updated_at) values (:id, :name, :search_name, :created_at, :updated_at) on conflict (search_name) where shop_id is null do update set times = landmark_requests.times + 1, updated_at = excluded.updated_at', $row);

        return true;
    }

    /**
     * Reçoit la proposition d'une vendeuse.
     *
     * @param  array{name: string, note: string, latitude?: float|null, longitude?: float|null}  $data
     *
     * @throws ApiException si le lieu existe, est déjà proposé, ou si trop de propositions attendent
     */
    public function propose(string $shopId, string $cityId, array $data): LandmarkRequest
    {
        return DB::transaction(function () use ($shopId, $cityId, $data): LandmarkRequest {
            // Deux appuis rapides : le second attend, puis voit la première proposition
            DB::table('shops')->where('id', $shopId)->lockForUpdate()->first();
            $key = Landmark::searchable($data['name']);
            if (Landmark::query()->where(['city_id' => $cityId, 'search_name' => $key, 'is_active' => true])->exists()) {
                throw ApiException::field('name', 'Ce repère existe déjà.');
            }
            $open = LandmarkRequest::query()->where(['shop_id' => $shopId, 'status' => 'open']);
            if ((clone $open)->where('search_name', $key)->exists()) {
                throw ApiException::field('name', 'Vous l’avez déjà proposé.');
            }
            if ($open->count() >= self::MAX_OPEN) {
                throw ApiException::field('name', 'Attendez notre réponse à vos autres propositions.');
            }

            return LandmarkRequest::query()->create([
                'shop_id' => $shopId, 'city_id' => $cityId, 'name' => trim($data['name']), 'search_name' => $key, 'note' => $data['note'],
                'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null, 'status' => 'open',
            ]);
        });
    }

    /**
     * Décide : le lieu devient un repère, ou il est écarté.
     *
     * @param  array{city_id: string, name: string, latitude: float, longitude: float}|null  $landmark  vide pour écarter
     *
     * @throws ApiException si quelqu'un a déjà décidé
     */
    public function decide(string $id, ?array $landmark): void
    {
        DB::transaction(static function () use ($id, $landmark): void {
            $request = LandmarkRequest::query()->lockForUpdate()->findOrFail($id);
            if ($request->status !== 'open') {
                throw new ApiException(ErrorCode::AlreadyTaken, 'Quelqu’un a déjà répondu.');
            }
            $added = $landmark ? Landmark::query()->create([...$landmark, 'is_checked' => true]) : null;
            $request->update(['status' => $added ? 'added' : 'refused', 'landmark_id' => $added?->id]);
        });
    }
}
