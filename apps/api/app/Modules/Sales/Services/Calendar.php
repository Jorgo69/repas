<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Passe d'une semaine type à de vraies dates. Toutes les heures sont celles du Bénin.
 */

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\WeeklyPlan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type Dates array{opens_at: CarbonImmutable, closes_at: CarbonImmutable, slots: list<array{starts_at: CarbonImmutable, ends_at: CarbonImmutable}>}
 */
final class Calendar
{
    public const ZONE = 'Africa/Porto-Novo';

    /** Une vente qui ferme dans moins d'une demi-heure ne vaut plus la peine de s'ouvrir. */
    private const WORTH_OPENING_MINUTES = 30;

    /** Semaines regardées pour trouver la prochaine vente. */
    private const LOOK_AHEAD = 12;

    /**
     * Dates de cette semaine-là.
     *
     * @return Dates
     */
    public static function dates(WeeklyPlan $plan, CarbonImmutable $monday): array
    {
        $at = static fn (int $day, string $time): CarbonImmutable => $monday->addDays($day - 1)->setTimeFromTimeString($time);
        $opens = $at($plan->opens_day, $plan->opens_time);
        $closes = $at($plan->closes_day, $plan->closes_time);
        // « Du jeudi au mardi » : la fermeture tombe la semaine d'après
        if ($closes->lessThanOrEqualTo($opens)) {
            $closes = $closes->addWeek();
        }
        $slots = [];
        foreach (DB::table('weekly_plan_slots')->where('weekly_plan_id', $plan->id)->orderBy('days_after_closing')->orderBy('starts_time')->get() as $slot) {
            $day = $closes->startOfDay()->addDays((int) $slot->days_after_closing);
            $slots[] = ['starts_at' => $day->setTimeFromTimeString($slot->starts_time)->utc(), 'ends_at' => $day->setTimeFromTimeString($slot->ends_time)->utc()];
        }

        return ['opens_at' => $opens->utc(), 'closes_at' => $closes->utc(), 'slots' => $slots];
    }

    /**
     * Prochaine semaine où ouvrir : ni sautée, ni déjà faite, ni presque finie.
     *
     * @return array{week: string, dates: Dates}|null
     */
    public static function next(WeeklyPlan $plan): ?array
    {
        $taken = DB::table('weekly_plan_skips')->where('weekly_plan_id', $plan->id)->pluck('week_start')
            ->merge(DB::table('sales')->where('weekly_plan_id', $plan->id)->pluck('week_start'))->flip();
        $now = CarbonImmutable::now(self::ZONE);
        // Une semaine plus tôt : une vente ouverte jeudi dernier peut encore être en cours
        $monday = $now->startOfWeek(CarbonImmutable::MONDAY)->subWeek();
        for ($i = 0; $i < self::LOOK_AHEAD; $i++, $monday = $monday->addWeek()) {
            $dates = self::dates($plan, $monday);
            if (! $taken->has($monday->toDateString()) && $dates['closes_at']->greaterThan($now->addMinutes(self::WORTH_OPENING_MINUTES))) {
                return ['week' => $monday->toDateString(), 'dates' => $dates];
            }
        }

        return null;
    }

    /** « vendredi 18 h », « samedi 2 janvier, 12 h 30 ». */
    public static function say(CarbonImmutable $date, bool $withDate = false): string
    {
        $local = $date->setTimezone(self::ZONE)->settings(['locale' => 'fr']);
        $hour = $local->minute === 0 ? $local->format('G')."\u{00A0}h" : $local->format('G')."\u{00A0}h\u{00A0}".$local->format('i');

        return $withDate ? $local->isoFormat('dddd D MMMM').', '.$hour : $local->isoFormat('dddd').' '.$hour;
    }
}
