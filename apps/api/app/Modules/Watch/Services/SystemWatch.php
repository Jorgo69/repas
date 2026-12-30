<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:37
 *
 * @ Description: Tout ce qui peut tomber en panne sans bruit, avec son état.
 */

declare(strict_types=1);

namespace App\Modules\Watch\Services;

use App\Modules\Messages\Services\Messenger;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Services\Calendar;
use App\Modules\Shops\Enums\ShopStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class SystemWatch
{
    public function __construct(private readonly Checks $checks, private readonly Messenger $messenger) {}

    /** @return list<array{key: string, label: string, is_ok: bool, detail: string}> */
    public function state(): array
    {
        $free = (int) round(100 * (float) disk_free_space(storage_path()) / max(1.0, (float) disk_total_space(storage_path())));
        $failed = DB::table('messages_sent')->where('status', 'failed')->where('created_at', '>', now()->subDay())->count();
        $jobs = DB::table('failed_jobs')->where('failed_at', '>', now()->subDay())->count();
        $payments = DB::table('payments')->where('status', 'started')->where('next_check_at', '<', now()->subMinutes(20))->count();
        $sales = Sale::query()->where('status', SaleStatus::Ready)->where('opens_at', '<', now()->subMinutes(10))->where('closes_at', '>', now())
            ->whereHas('shop', static fn ($shop) => $shop->where('status', ShopStatus::Approved)->where('is_hidden', false))->whereHas('dishes.dish', static fn ($dish) => $dish->where('status', 'active'))->count();

        return [
            $this->recent('scheduler', 'Horloge', 5), $this->recent('queue', 'Envois et tâches de fond', 10),
            $this->line('messages', 'Emails et SMS', $failed === 0, $failed === 0 ? 'Aucun échec depuis 24 h' : "{$failed} non envoyé(s) depuis 24 h"),
            $this->line('jobs', 'Tâches ratées', $jobs === 0, $jobs === 0 ? 'Aucune depuis 24 h' : "{$jobs} depuis 24 h"),
            $this->line('payments', 'Vérification des paiements', $payments === 0, $payments === 0 ? 'À jour' : "{$payments} en retard"),
            $this->line('sales', 'Ouverture des ventes', $sales === 0, $sales === 0 ? 'À l’heure' : "{$sales} aurai(en)t dû s’ouvrir"),
            $this->line('disk', 'Place sur le disque', $free >= (int) config('watch.min_free_percent'), "{$free} % libre"),
            ...(config('watch.backups') ? [$this->recent('backup', 'Sauvegarde', 60), $this->recent('restore', 'Essai de restauration', 40 * 24 * 60)] : [$this->line('backup', 'Sauvegarde', ! app()->isProduction(), 'Désactivée')]),
        ];
    }

    /** @return list<array{key: string, label: string, is_ok: bool, detail: string}> ce qui ne va pas */
    public function problems(): array
    {
        return array_values(array_filter($this->state(), static fn (array $line): bool => ! $line['is_ok']));
    }

    /** Écrit aux administrateurs : un message par panne et par jour. */
    public function tell(): void
    {
        $emails = DB::table('staff_members')->join('staff_roles', 'staff_id', '=', 'staff_members.id')->where('role', 'admin')->where('status', 'active')->pluck('email');
        foreach ($this->problems() as $problem) {
            foreach ($emails as $email) {
                $this->messenger->send((string) $email, 'system_alert', ['label' => $problem['label'], 'detail' => $problem['detail'], 'url' => config('app.admin_url').'/technique'], $problem['key'].':'.now()->toDateString().':'.$email);
            }
        }
    }

    /**
     * Un contrôle qui doit revenir régulièrement.
     *
     * @return array{key: string, label: string, is_ok: bool, detail: string}
     */
    private function recent(string $name, string $label, int $minutes): array
    {
        ['ok_at' => $ok, 'failed_at' => $failed, 'detail' => $detail] = $this->checks->last($name);
        $hasFailed = $failed !== null && ($ok === null || $failed->greaterThan($ok));
        $isLate = $ok === null || $ok->lessThan(CarbonImmutable::now()->subMinutes($minutes));
        $text = $ok === null ? 'Jamais réussi' : 'Dernière réussite '.Calendar::say($ok, true);

        return $this->line($name, $label, ! $hasFailed && ! $isLate, $hasFailed ? "{$text}. Échec : {$detail}" : $text);
    }

    /** @return array{key: string, label: string, is_ok: bool, detail: string} */
    private function line(string $key, string $label, bool $isOk, string $detail): array
    {
        return ['key' => $key, 'label' => $label, 'is_ok' => $isOk, 'detail' => $detail];
    }
}
