<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:03
 *
 * @ Description: Règles de structure vérifiées sur tout le code : types stricts, modules rangés, fichiers courts.
 */

declare(strict_types=1);

arch('types stricts partout')->expect('App')->toUseStrictTypes();
arch('aucun reste de mise au point')->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();
arch('le code partagé ne dépend d’aucun module')->expect('App\Shared')->not->toUse('App\Modules');

it('garde chaque fichier sous 300 lignes', function (): void {
    $longs = [];
    foreach (['app', 'tests', 'config', 'database', 'routes'] as $dossier) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/'.$dossier, FilesystemIterator::SKIP_DOTS)) as $fichier) {
            if ($fichier->getExtension() === 'php' && count(file($fichier->getPathname())) > 300) {
                $longs[] = $fichier->getFilename();
            }
        }
    }
    expect($longs)->toBe([]);
});
