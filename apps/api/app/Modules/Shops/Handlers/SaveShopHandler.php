<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Crée ou change la fiche d'une boutique, après contrôle de son nom.
 */

declare(strict_types=1);

namespace App\Modules\Shops\Handlers;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Enums\SubjectType;
use App\Modules\Content\Services\Moderation;
use App\Modules\Content\Services\Photos;
use App\Modules\Content\Services\TextGuard;
use App\Modules\Places\Models\Landmark;
use App\Modules\Shops\Commands\SaveShop;
use App\Modules\Shops\Models\Shop;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SaveShopHandler implements CommandHandler
{
    public function __construct(private readonly TextGuard $guard, private readonly Moderation $moderation, private readonly Photos $photos) {}

    /**
     * @param  SaveShop  $command
     *
     * @throws ApiException 409 boutique déjà ouverte, 422 nom ou repère refusé
     */
    public function handle(Command $command): Shop
    {
        $values = $command->values;
        $signals = $this->guard->check(['name' => $values['name'] ?? null]);

        return DB::transaction(function () use ($command, $values, $signals): Shop {
            $shop = Shop::query()->where('user_id', $command->userId)->lockForUpdate()->first();
            if ($command->isNew && $shop !== null) {
                throw new ApiException(ErrorCode::AlreadyExists, 'Vous avez déjà une boutique.');
            }
            $shop ??= $command->isNew ? new Shop(['user_id' => $command->userId, 'slug' => $this->freeSlug((string) $values['name'])]) : throw new ApiException(ErrorCode::NotFound);
            $shop->fill($values);
            // Un repère d'une autre ville donnerait une fausse distance
            if ($shop->landmark_id !== null && Landmark::query()->whereKey($shop->landmark_id)->where('city_id', $shop->city_id)->doesntExist()) {
                throw ApiException::field('landmark_id', 'Choisissez un repère de cette ville.');
            }
            if ($shop->isDirty('photo_file_id') && $shop->photo_file_id !== null) {
                $this->photos->mine($shop->photo_file_id, $command->userId, FilePurpose::Shop, 'photo_file_id');
            }
            $shop->save();
            $this->moderation->flag(SubjectType::Shop, $shop->id, $signals);

            return $shop;
        });
    }

    /** Adresse lisible, « chez-afi », avec une suite courte si elle est prise. Elle ne change plus ensuite. */
    private function freeSlug(string $name): string
    {
        $slug = Str::limit(Str::slug($name), 60, '') ?: 'boutique';

        return Shop::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
    }
}
