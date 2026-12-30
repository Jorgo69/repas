<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 00:19
 *
 * @ Description: Abonnés d'une boutique : demander, confirmer, arrêter. Seuls les accords confirmés reçoivent des emails.
 */

declare(strict_types=1);

namespace App\Modules\Loyalty\Services;

use App\Modules\Identity\Services\Contact;
use App\Modules\Messages\Services\Messenger;
use App\Modules\Orders\Services\SecretLinks;
use App\Modules\Shops\Models\Shop;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Follows
{
    public function __construct(private readonly SecretLinks $secrets, private readonly Messenger $messenger) {}

    /** Demande à suivre. Rien ne part ensuite sans le clic dans l'email : personne n'abonne un autre. */
    public function ask(Shop $shop, string $email): void
    {
        $email = $this->email($email);
        DB::table('followers')->insertOrIgnore(['id' => (string) Str::uuid7(), 'shop_id' => $shop->id, 'email' => $email, 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table('followers')->where('shop_id', $shop->id)->where('email', $email)->first();
        // Déjà abonné : même réponse à l'écran, sinon on saurait qui suit qui
        if ($row === null || ($row->confirmed_at !== null && $row->stopped_at === null)) {
            return;
        }
        // Une demande par jour au plus à la même adresse
        $this->messenger->send($email, 'follow_confirm', ['shop' => $shop->name, 'url' => $this->url('confirmer', $row->id, (string) $row->stopped_at)], $row->id.':'.$row->stopped_at.':'.now()->toDateString());
    }

    /**
     * Confirme depuis l'email.
     *
     * @return array{name: string, slug: string}
     */
    public function confirm(string $token): array
    {
        $row = $this->find('confirmer', $token);
        DB::table('followers')->where('id', $row->id)->update(['confirmed_at' => now(), 'stopped_at' => null, 'updated_at' => now()]);

        return $this->shop($row->shop_id);
    }

    /**
     * Arrête en un clic. Recliquer ne change rien.
     *
     * @return array{name: string, slug: string}
     */
    public function stop(string $token): array
    {
        $row = $this->find('arreter', $token);
        DB::table('followers')->where('id', $row->id)->whereNull('stopped_at')->update(['stopped_at' => now(), 'updated_at' => now()]);

        return $this->shop($row->shop_id);
    }

    /** Lien d'arrêt, présent dans chaque email. */
    public function stopUrl(string $id): string
    {
        return $this->url('arreter', $id);
    }

    /** @return Builder abonnés qui reçoivent les emails */
    public function active(string $shopId): Builder
    {
        return DB::table('followers')->where('shop_id', $shopId)->whereNotNull('confirmed_at')->whereNull('stopped_at');
    }

    /** Adresse email propre ; un numéro est refusé. */
    public function email(string $text): string
    {
        $contact = Contact::parse($text, 'email');

        return $contact->isEmail ? $contact->value : throw ApiException::field('email', 'Donnez une adresse email.');
    }

    /** Adresse d'une action. Le secret dépend du dernier arrêt : un vieux lien ne réabonne personne. */
    private function url(string $action, string $id, string $since = ''): string
    {
        return config('app.web_url')."/abonnement/{$action}/{$id}.".$this->secrets->token('abonnement-'.$action, $id.$since);
    }

    /** Retrouve l'abonné si le lien est vrai. */
    private function find(string $action, string $token): stdClass
    {
        [$id, $secret] = [...explode('.', $token, 2), ''];

        return $this->secrets->find($token, function () use ($action, $id, $secret): ?stdClass {
            $row = Str::isUuid($id) ? DB::table('followers')->where('id', $id)->first() : null;
            if ($row === null) {
                return null;
            }
            // Déjà confirmé : recliquer sur le même email reste vrai
            $since = $action === 'confirmer' ? (string) $row->stopped_at : '';

            return hash_equals($this->secrets->token('abonnement-'.$action, $id.$since), $secret) ? $row : null;
        });
    }

    /** @return array{name: string, slug: string} */
    private function shop(string $id): array
    {
        $shop = Shop::query()->find($id) ?? throw new ApiException(ErrorCode::NotFound);

        return ['name' => $shop->name, 'slug' => $shop->slug];
    }
}
