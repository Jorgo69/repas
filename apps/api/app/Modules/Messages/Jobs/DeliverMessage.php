<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Envoie un message en arrière-plan. Réessaie en cas de panne, puis le marque en échec.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
 */

declare(strict_types=1);

namespace App\Modules\Messages\Jobs;

use App\Modules\Messages\Enums\Channel;
use App\Modules\Messages\Mail\PlainMail;
use App\Modules\Messages\Services\SmsSender;
use App\Shared\Settings\Settings;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;

/** Chiffré dans la file : les valeurs peuvent contenir un code ou un lien secret. */
final class DeliverMessage implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> attente en secondes avant chaque nouvel essai */
    public array $backoff = [10, 60, 300, 900];

    /** @param  array<string, string|int>  $data */
    public function __construct(private readonly string $messageId, private readonly array $data) {}

    /** Écrit le texte et l'envoie par le bon moyen. */
    public function handle(SmsSender $sms, Settings $settings): void
    {
        $message = DB::table('messages_sent')->where('id', $this->messageId)->where('status', '<>', 'sent')->first();
        if ($message === null) {
            return;
        }
        $data = [...$this->data, 'app' => $settings->string('app_name')];
        // « chez Chez Afi » : beaucoup de boutiques portent ce nom
        $line = static fn (string $part): string => str_replace('chez Chez ', 'chez ', (string) Lang::get("messages.{$message->template}.{$part}", $data));
        $url = isset($this->data['url']) ? (string) $this->data['url'] : null;

        if ($message->channel === Channel::Email->value) {
            Mail::to($message->recipient)->send(new PlainMail($line('title'), $line('text'), $url, $url ? $line('action') : null, isset($this->data['stop_url']) ? (string) $this->data['stop_url'] : null));
        } else {
            $sms->send($message->recipient, trim($data['app'].' : '.$line('text').' '.$url));
        }
        DB::table('messages_sent')->where('id', $this->messageId)->update(['status' => 'sent', 'updated_at' => now()]);
    }

    /** Dernier essai raté : l'équipe le verra. */
    public function failed(): void
    {
        DB::table('messages_sent')->where('id', $this->messageId)->update(['status' => 'failed', 'updated_at' => now()]);
    }
}
