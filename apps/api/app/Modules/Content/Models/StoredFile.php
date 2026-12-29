<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Fiche d'un fichier. Le contenu est sur le disque, jamais en base.
 */

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Enums\ReviewState;
use App\Shared\Database\Model;

/**
 * @property string $id
 * @property FilePurpose $purpose
 * @property string $visibility
 * @property ReviewState $review_state
 * @property string|null $user_id
 * @property int|null $fingerprint
 * @property string|null $refusal_reason
 * @property int $size_bytes
 */
final class StoredFile extends Model
{
    protected $table = 'files';

    protected $casts = ['purpose' => FilePurpose::class, 'review_state' => ReviewState::class];
}
