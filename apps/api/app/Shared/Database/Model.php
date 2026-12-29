<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Base de toutes les tables : identifiant UUID v7, dates en UTC qui ne changent pas par accident.
 */

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model as Eloquent;

abstract class Model extends Eloquent
{
    use HasUuids;

    // Aucune donnée d'une requête n'entre directement dans un modèle : chaque classe choisit ses champs
    protected $guarded = [];
}
