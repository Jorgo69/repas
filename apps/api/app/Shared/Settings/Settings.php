<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Lit et change les réglages du métier. Une valeur ne s'écrase jamais : la nouvelle s'ajoute, avec sa date.
 */

declare(strict_types=1);

namespace App\Shared\Settings;

use Carbon\CarbonImmutable as Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Une seule instance par appel : la table n'est lue qu'une fois. */
final class Settings
{
    /** @var array<string, mixed>|null valeurs en vigueur */
    private ?array $current = null;

    /** Réglage en nombre entier. */
    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    /** Réglage en texte. */
    public function string(string $key): string
    {
        return (string) $this->get($key);
    }

    /**
     * Ajoute une valeur, en vigueur maintenant ou plus tard.
     *
     * @param  int|string  $value
     */
    public function change(string $key, mixed $value, Carbon $from, ?string $staffId, ?string $reason): void
    {
        DB::table('setting_versions')->insert([
            'id' => (string) Str::uuid7(), 'key' => $key, 'value' => json_encode($value), 'applies_from' => $from,
            'staff_id' => $staffId, 'reason' => $reason, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->current = null;
    }

    /** Valeur en vigueur, ou valeur de départ. */
    private function get(string $key): mixed
    {
        $catalog = SettingCatalog::all();
        if (! isset($catalog[$key])) {
            throw new InvalidArgumentException("Réglage inconnu : {$key}");
        }
        // La dernière valeur dont la date est passée
        $this->current ??= DB::table('setting_versions')->where('applies_from', '<=', now())
            ->orderBy('applies_from')->pluck('value', 'key')->map(static fn ($json) => json_decode((string) $json, true))->all();

        return $this->current[$key] ?? $catalog[$key]['default'];
    }
}
