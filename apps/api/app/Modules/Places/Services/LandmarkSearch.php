<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: Cherche un repère : les plus connus sans rien écrire, puis par mots, puis malgré une faute.
 */

declare(strict_types=1);

namespace App\Modules\Places\Services;

use App\Modules\Places\Models\Landmark;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class LandmarkSearch
{
    private const LIMIT = 8;

    /** Mots qui ne désignent aucun lieu : « marché fifadji » doit trouver « Fifadji ». */
    private const COMMON = ['marche', 'carrefour', 'pharmacie', 'eglise', 'mosquee', 'hopital', 'clinique', 'ecole', 'college', 'quartier', 'rond', 'point', 'place', 'gare', 'station', 'stade', 'rue', 'pres', 'loin', 'pas', 'cote', 'derriere', 'devant', 'face', 'non', 'vers', 'zone', 'saint', 'sainte', 'les', 'des', 'aux'];

    /** @return Collection<int, Landmark> les plus connus */
    public function main(?string $cityId): Collection
    {
        return $this->open($cityId)->where('is_main', true)->limit(self::LIMIT)->get($this->fields());
    }

    /**
     * Repères qui contiennent chaque mot tapé, dans n'importe quel ordre.
     *
     * @return Collection<int, Landmark>
     */
    public function exact(string $text, ?string $cityId): Collection
    {
        $query = $this->open($cityId);
        foreach ($this->words($text) as $word) {
            $query->where('search_name', 'like', '%'.addcslashes($word, '%_\\').'%');
        }

        return $query->limit(self::LIMIT)->get($this->fields());
    }

    /**
     * Repères ressemblants : mots passe-partout ignorés, une ou deux lettres de différence admises.
     *
     * @return Collection<int, Landmark>
     */
    public function close(string $text, ?string $cityId): Collection
    {
        $wanted = array_filter($this->words($text), static fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, self::COMMON, true));
        if ($wanted === []) {
            return new Collection;
        }

        // Quelques centaines de repères au plus : comparer ici évite une extension de la base
        return $this->open($cityId)->get([...$this->fields(), 'search_name'])
            ->filter(function (Landmark $one) use ($wanted): bool {
                $names = $this->words((string) $one->getAttribute('search_name'));

                return array_all($wanted, static fn (string $word): bool => array_any($names, static fn (string $name): bool => self::isNear($word, $name)));
            })->take(self::LIMIT)->each(static fn (Landmark $one) => $one->makeHidden('search_name'))->values();
    }

    /** Même mot, à une ou deux lettres près selon sa longueur. Les octets suffisent : le texte est sans accent. */
    private static function isNear(string $word, string $name): bool
    {
        $word = substr($word, 0, 60);
        $length = strlen($word);

        return levenshtein($word, $name) <= ($length >= 6 ? 2 : ($length >= 4 ? 1 : 0));
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        return array_values(array_filter(preg_split("/[\s'’,.()-]+/u", Landmark::searchable($text)) ?: [], static fn (string $word): bool => $word !== ''));
    }

    /** @return Builder<Landmark> repères visibles, les plus connus d'abord */
    private function open(?string $cityId): Builder
    {
        return Landmark::query()->join('cities', 'cities.id', '=', 'city_id')->where('is_active', true)->where('is_open', true)
            ->when($cityId, static fn (Builder $query, string $city) => $query->where('city_id', $city))
            ->orderByDesc('is_main')->orderBy('landmarks.name');
    }

    /** @return list<string> */
    private function fields(): array
    {
        return ['landmarks.id', 'landmarks.name', 'cities.name as city'];
    }
}
