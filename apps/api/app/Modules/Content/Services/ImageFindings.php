<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Ce que l'analyse a trouvé dans une image.
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

final readonly class ImageFindings
{
    /**
     * @param  string  $text  mots lus avec certitude
     * @param  string  $doubtful  tous les mots, même devinés
     * @param  list<string>  $codes  contenu des QR codes
     * @param  int  $nudity  de 0 à 100
     */
    public function __construct(public string $text = '', public string $doubtful = '', public array $codes = [], public int $nudity = 0) {}
}
