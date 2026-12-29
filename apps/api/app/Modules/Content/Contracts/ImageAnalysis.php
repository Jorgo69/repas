<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Analyse d'une image : le vrai service, ou un faux dans les tests.
 */

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Services\ImageFindings;
use RuntimeException;

interface ImageAnalysis
{
    /**
     * @param  string  $image  image déjà nettoyée
     *
     * @throws RuntimeException si le service ne répond pas
     */
    public function look(string $image): ImageFindings;
}
