<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Ajoute une valeur de réglage et garde la trace de l'ancienne.
 */

declare(strict_types=1);

namespace App\Modules\Team\Handlers;

use App\Modules\Team\Commands\ChangeSetting;
use App\Shared\Audit\Audit;
use App\Shared\Bus\Command;
use App\Shared\Bus\CommandHandler;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use App\Shared\Settings\SettingCatalog;
use App\Shared\Settings\Settings;
use Carbon\CarbonImmutable as Carbon;
use Illuminate\Support\Facades\Validator;

final class ChangeSettingHandler implements CommandHandler
{
    public function __construct(private readonly Settings $settings, private readonly Audit $audit) {}

    /**
     * @param  ChangeSetting  $command
     *
     * @throws ApiException réglage inconnu, valeur hors limites ou date passée
     */
    public function handle(Command $command): null
    {
        $setting = SettingCatalog::all()[$command->key] ?? throw new ApiException(ErrorCode::NotFound);
        Validator::make(['value' => $command->value], ['value' => 'required|'.$setting['rule']])->validate();
        $value = is_int($setting['default']) ? (int) $command->value : (string) $command->value;
        $from = $command->from === null ? now() : Carbon::parse($command->from);
        if ($from->lessThan(now()->subMinute())) {
            throw ApiException::field('from', 'Choisissez une date à venir.');
        }
        $before = is_int($value) ? $this->settings->int($command->key) : $this->settings->string($command->key);
        $this->settings->change($command->key, $value, $from, $command->staffId, $command->reason);
        $this->audit->record('setting.changed', 'setting', null, ['key' => $command->key, 'avant' => $before, 'apres' => $value]);

        return null;
    }
}
