<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Règles communes aux options d'un plat et d'un plat modèle.
 */

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Shared\Errors\ApiException;

final class OptionRules
{
    /** @return array<string, string> règles de validation */
    public static function rules(): array
    {
        return [
            'option_groups' => 'array|max:10', 'option_groups.*.id' => 'nullable|uuid', 'option_groups.*.name' => 'required|string|max:60',
            'option_groups.*.min_choices' => 'required|integer|between:0,20', 'option_groups.*.max_choices' => 'required|integer|between:1,20',
            'option_groups.*.options' => 'required|array|min:1|max:30', 'option_groups.*.options.*.id' => 'nullable|uuid',
            'option_groups.*.options.*.name' => 'required|string|max:60', 'option_groups.*.options.*.extra_price' => 'required|integer|between:0,100000',
        ];
    }

    /**
     * Un client doit toujours pouvoir faire les choix demandés.
     *
     * @param  list<array{name: string, min_choices: int, max_choices: int, options: list<array{name: string, extra_price: int}>}>  $groups
     *
     * @throws ApiException 422 minimum impossible à atteindre
     */
    public static function check(array $groups): void
    {
        foreach ($groups as $index => $group) {
            if ($group['min_choices'] > min($group['max_choices'], count($group['options']))) {
                throw ApiException::field("option_groups.{$index}.min_choices", "« {$group['name']} » demande plus de choix qu’il n’y en a.");
            }
        }
    }

    /**
     * Tous les textes à contrôler, avec le nom de leur champ.
     *
     * @param  list<array{name: string, options: list<array{name: string}>}>  $groups
     * @return array<string, string>
     */
    public static function texts(array $groups): array
    {
        $texts = [];
        foreach ($groups as $g => $group) {
            $texts["option_groups.{$g}.name"] = $group['name'];
            foreach ($group['options'] as $o => $option) {
                $texts["option_groups.{$g}.options.{$o}.name"] = $option['name'];
            }
        }

        return $texts;
    }
}
