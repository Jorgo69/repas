<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Appelle notre service d'analyse, sur le réseau interne.
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Contracts\ImageAnalysis;
use Illuminate\Support\Facades\Http;

final class HttpImageAnalysis implements ImageAnalysis
{
    /** Envoie l'image et lit la réponse. Une erreur remonte : la tâche réessaiera. */
    public function look(string $image): ImageFindings
    {
        $answer = Http::baseUrl((string) config('services.analyse.url'))->connectTimeout(3)->timeout(45)
            ->withBody($image, 'image/webp')->post('/analyse')->throw();

        /** @var list<string> $codes */
        $codes = (array) $answer->json('codes', []);

        return new ImageFindings((string) $answer->json('text'), (string) $answer->json('doubtful'), $codes, (int) $answer->json('nudity'));
    }
}
