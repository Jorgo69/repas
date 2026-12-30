<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 08:08
 *
 * @ Description: Choix proposés par chaque vendeuse d'essai, plat par plat.
 */

declare(strict_types=1);

namespace Database\Seeders;

/** Les choix que chaque vendeuse d'essai propose, plat par plat : aucune ne propose la même chose, comme en vrai. */
final class DemoChoices
{
    /** « Boutique > Plat », puis chaque groupe : choix obligatoires, choix possibles, prix en plus. Un plat absent n'a aucun choix. */
    private const array ALL = [
        'Chez Afi > Atassi' => ['Protéine' => [1, 1, ['Œuf' => 0, 'Poisson frit' => 300, 'Poulet' => 500]], 'En plus' => [0, 2, ['Avocat' => 200, 'Gari' => 0, 'Aloko' => 200]]],
        'Chez Afi > Riz au gras, aileron' => ['Aileron' => [1, 1, ['2 morceaux' => 0, '4 morceaux' => 600]], 'À retirer' => [0, 2, ['Sans piment' => 0, 'Sans oignon' => 0]]],
        'Chez Afi > Akassa poisson' => ['Poisson' => [1, 1, ['Frit' => 0, 'Braisé' => 300]]],
        'Chez Afi > Pâte et sauce poisson' => ['Piment' => [1, 1, ['Doux' => 0, 'Fort' => 0]]],

        'Maman Bénédicte > Igname pilée' => ['Viande' => [1, 1, ['Fromage peulh' => 0, 'Bœuf' => 300, 'Agouti' => 1500]], 'Boule en plus' => [0, 1, ['Une boule' => 500]]],
        'Maman Bénédicte > Pâte noire aux légumes' => ['Avec' => [1, 1, ['Œuf' => 0, 'Fromage peulh' => 200, 'Crabe' => 700]]],
        'Maman Bénédicte > Piron et poisson' => ['Taille du poisson' => [1, 1, ['Moyen' => 0, 'Grand' => 800]]],
        'Maman Bénédicte > Haricots à l’huile rouge' => ['En plus' => [0, 2, ['Gari' => 0, 'Poisson frit' => 350]]],

        'La Table de Rachelle > Aloko et poisson braisé' => ['Poisson' => [1, 1, ['Carpe' => 0, 'Bar' => 1000]], 'Sauce' => [0, 2, ['Moyo' => 0, 'Piment vert' => 0]]],
        'La Table de Rachelle > Riz aux légumes' => ['Avec' => [1, 1, ['Sans viande' => 0, 'Poulet' => 500, 'Crevettes' => 1000]]],
        'La Table de Rachelle > Poulet sauce tomate' => ['Accompagnement' => [1, 1, ['Riz blanc' => 0, 'Couscous' => 0, 'Frites' => 300]]],
        'La Table de Rachelle > Salade composée' => ['À retirer' => [0, 3, ['Sans œuf' => 0, 'Sans betterave' => 0, 'Sans mayonnaise' => 0]]],

        'Délices de Calavi > Abobo et gari' => ['Gari' => [1, 1, ['Un peu' => 0, 'Beaucoup' => 100]], 'En plus' => [0, 2, ['Poisson frit' => 350, 'Œuf' => 150, 'Huile rouge' => 0]]],
        'Délices de Calavi > Ablo et poisson' => ['Nombre d’ablo' => [1, 1, ['4 ablo' => 0, '6 ablo' => 300]]],
        'Délices de Calavi > Atassi poisson' => ['À retirer' => [0, 2, ['Sans piment' => 0, 'Sans tomate' => 0]]],

        'Cuisine Sika > Igname pilée, sauce arachide' => ['Viande' => [1, 1, ['Bœuf' => 0, 'Pintade' => 700]], 'En plus' => [0, 1, ['Fromage peulh' => 300]]],
        'Cuisine Sika > Igname pilée, sauce tchayo' => ['Viande' => [1, 1, ['Fromage peulh' => 0, 'Poisson fumé' => 500]]],
        'Cuisine Sika > Atassi' => ['Sauce' => [1, 1, ['Tomate' => 0, 'Piment noir' => 0]], 'Protéine' => [0, 3, ['Œuf' => 100, 'Saucisse' => 200, 'Fromage peulh' => 200]]],
    ];

    /** @return array<string, array{int, int, array<string, int>}> groupes de choix d'un plat */
    public static function of(string $shop, string $dish): array
    {
        return self::ALL["{$shop} > {$dish}"] ?? [];
    }
}
