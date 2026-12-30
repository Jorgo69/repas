<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Ménage de chaque nuit : ce qui ne sert plus et n'a pas de raison d'être gardé.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

declare(strict_types=1);

namespace App\Modules\Watch\Services;

use App\Modules\Content\Enums\ReviewState;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use Illuminate\Support\Facades\DB;

final class Cleaner
{
    /** Une photo envoyée sans jamais être enregistrée. */
    private const UNUSED_PHOTO_DAYS = 2;

    /** Trace d'un envoi : numéro ou email de la personne. */
    private const MESSAGE_DAYS = 180;

    public function __construct(private readonly Photos $photos) {}

    /** @return array<string, int> nombre de lignes enlevées, par sujet */
    public function clean(): array
    {
        return [
            'request_keys' => DB::table('request_keys')->where('expires_at', '<', now())->delete(),
            'login_codes' => DB::table('login_codes')->where('expires_at', '<', now()->subDay())->delete(),
            'sessions' => DB::table('sessions')->where('expires_at', '<', now())->delete(),
            'messages_sent' => DB::table('messages_sent')->where('created_at', '<', now()->subDays(self::MESSAGE_DAYS))->delete(),
            'waiting_list' => DB::table('waiting_list')->where('created_at', '<', now()->subDays(self::MESSAGE_DAYS))->delete(),
            // Un lieu que plus personne ne cherche n'a pas besoin de réponse
            'landmark_requests' => DB::table('landmark_requests')->whereNull('shop_id')->where('status', 'open')->where('updated_at', '<', now()->subDays(self::MESSAGE_DAYS))->delete(),
            'files' => $this->photos(),
        ];
    }

    /** Photos sans maître. Une photo refusée garde sa fiche : elle sert à reconnaître son retour. */
    private function photos(): int
    {
        $query = StoredFile::query()->where('created_at', '<', now()->subDays(self::UNUSED_PHOTO_DAYS))->whereIn('review_state', [ReviewState::Checking, ReviewState::Published]);
        // Toute colonne qui pointe vers une photo compte, même ajoutée plus tard
        $links = DB::select("select c.conrelid::regclass::text as source, a.attname as field from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1] where c.contype = 'f' and c.confrelid = 'files'::regclass");
        foreach ($links as $link) {
            $query->whereNotExists(static fn ($used) => $used->selectRaw('1')->from($link->source)->whereColumn($link->source.'.'.$link->field, 'files.id'));
        }
        $files = $query->limit(500)->get();
        $files->each($this->photos->forget(...));

        return $files->count();
    }
}
