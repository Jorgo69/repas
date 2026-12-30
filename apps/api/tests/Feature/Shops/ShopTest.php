<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: De l'inscription à la validation : lieu, pièce, numéro de retrait, décision de l'équipe.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

declare(strict_types=1);

use App\Modules\Messages\Mail\PlainMail;
use App\Modules\Places\Models\City;
use App\Modules\Places\Models\Landmark;
use App\Modules\Shops\Models\PayoutAccount;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Services\DeliveryPrices;
use Database\Seeders\StartSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->seed(StartSeeder::class);
    $this->city = City::query()->where('name', 'Cotonou')->value('id');
    $this->shop = ['name' => 'Chez Afi', 'city_id' => $this->city, 'place_description' => 'Portail bleu, en face de la pharmacie'];
});

/** Envoie la pièce de la personne connectée. */
function sendIdentity(TestCase $test, int $seed = 40): void
{
    $id = $test->postJson('/v1/files', ['file' => photo($seed), 'purpose' => 'identity'])->assertCreated()->json('id');
    $test->postJson('/v1/my-shop/identity', ['file_id' => $id, 'full_name' => 'Afi Dossou', 'accept_terms' => true])->assertCreated();
}

it('ouvre une boutique, seulement une, avec une adresse lisible', function (): void {
    $this->postJson('/v1/my-shop', $this->shop)->assertUnauthorized();
    $this->asUser();
    $this->getJson('/v1/my-shop')->assertNotFound();
    $this->postJson('/v1/my-shop', [...$this->shop, 'name' => 'Afi 01 97 11 22 33'])->assertUnprocessable()->assertJsonPath('error.code', 'contact_not_allowed');
    $this->postJson('/v1/my-shop', [...$this->shop, 'latitude' => 6.37])->assertUnprocessable()->assertJsonPath('error.fields.longitude', 'Remplissez ce champ.');
    // Une position à Paris est une erreur
    $this->postJson('/v1/my-shop', [...$this->shop, 'latitude' => 48.8, 'longitude' => 2.3])->assertUnprocessable();
    $this->postJson('/v1/my-shop', $this->shop)->assertCreated()->assertJsonPath('slug', 'chez-afi');
    $this->postJson('/v1/my-shop', $this->shop)->assertConflict();
    $this->getJson('/v1/my-shop')->assertOk()->assertJsonPath('status', 'incomplete')->assertJsonPath('has_position', false);

    $this->asUser();
    expect($this->postJson('/v1/my-shop', $this->shop)->assertCreated()->json('slug'))->toStartWith('chez-afi-');
});

it('trouve un repère en quelques lettres, et refuse celui d’une autre ville', function (): void {
    $this->getJson('/v1/landmarks?q=etoile')->assertOk()->assertJsonPath('data.0.name', 'Place de l’Étoile Rouge');
    $this->getJson('/v1/landmarks?q=saint marche mich')->assertJsonCount(1, 'data')->assertJsonPath('is_close', false);
    $this->getJson('/v1/landmarks?q=%25%25')->assertJsonCount(0, 'data');
    $this->asUser();
    $far = Landmark::query()->where('city_id', '<>', $this->city)->value('id');
    $this->postJson('/v1/my-shop', [...$this->shop, 'landmark_id' => $far])->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['landmark_id']]]);
});

it('envoie le compte à l’équipe quand la pièce et le numéro sont là, puis le valide', function (): void {
    Mail::fake();
    $seller = $this->asUser();
    $seller->update(['email' => 'afi@wadu.test']);
    $this->postJson('/v1/my-shop', $this->shop)->assertCreated();
    sendIdentity($this);
    $this->getJson('/v1/my-shop')->assertJsonPath('status', 'incomplete')->assertJsonPath('has_identity', true);
    $this->postJson('/v1/my-shop/payout-accounts', ['network' => 'mtn', 'phone' => '01 97 00 11 22', 'holder_name' => 'Afi Dossou'])->assertCreated();
    $mine = $this->getJson('/v1/my-shop')->assertJsonPath('status', 'to_review')->assertJsonPath('payout_accounts.0.last4', '1122');
    expect($mine->getContent())->not->toContain('97001122')->and(DB::table('payout_accounts')->value('phone_encrypted'))->not->toContain('97001122');
    expect(DB::table('consents')->where('document', 'vendor_terms')->count())->toBe(1);

    $this->asGuest();
    $this->asStaff('support');
    $this->getJson('/v1/team/shop-reviews')->assertForbidden();
    $this->getJson('/v1/team/todo')->assertJsonPath('data', []);
    $this->asStaff('verification');
    $this->getJson('/v1/team/todo')->assertJsonPath('data.0.key', 'shop_reviews')->assertJsonPath('data.0.count', 1);
    $review = $this->getJson('/v1/team/shop-reviews')->assertOk()->assertJsonPath('data.0.payout.phone', '+2290197001122')->assertJsonPath('data.0.person.name', 'Afi Dossou')->json('data.0');

    // Voir la pièce laisse une trace
    $url = $this->getJson("/v1/team/shop-reviews/{$review['id']}/document")->assertOk()->json('url');
    $this->get(strstr($url, '/v1/'))->assertOk();
    expect(DB::table('audit_logs')->where('action', 'identity.viewed')->count())->toBe(1);

    $this->postJson("/v1/team/shop-reviews/{$review['id']}/decision", ['result' => 'to_fix'])->assertUnprocessable();
    $this->postJson("/v1/team/shop-reviews/{$review['id']}/decision", ['result' => 'to_fix', 'reason' => 'Le nom du titulaire est différent.'])->assertOk();
    $this->postJson("/v1/team/shop-reviews/{$review['id']}/decision", ['result' => 'approved'])->assertConflict();
    Mail::assertSent(PlainMail::class, 1);

    // Elle corrige seulement son numéro : la pièce ressert
    $this->asGuest();
    $this->asUser($seller);
    $this->getJson('/v1/my-shop')->assertJsonPath('status', 'to_fix')->assertJsonPath('status_reason', 'Le nom du titulaire est différent.');
    $this->postJson('/v1/my-shop/payout-accounts', ['network' => 'moov', 'phone' => '0195000001', 'holder_name' => 'Afi Dossou'])->assertCreated();
    $this->asGuest();
    $this->asStaff('verification');
    $again = $this->getJson('/v1/team/shop-reviews')->assertJsonPath('data.0.history.0.result', 'to_fix')->json('data.0.id');
    $this->postJson("/v1/team/shop-reviews/{$again}/decision", ['result' => 'approved'])->assertOk();
    expect(Shop::query()->first()?->isPublic())->toBeTrue()->and(PayoutAccount::query()->whereNull('verified_at')->count())->toBe(0);
});

it('fait attendre 24 h un nouveau numéro de retrait et prévient la vendeuse', function (): void {
    $this->asUser();
    $this->postJson('/v1/my-shop', $this->shop);
    $account = ['network' => 'mtn', 'phone' => '0197001122', 'holder_name' => 'Afi Dossou'];
    $this->postJson('/v1/my-shop/payout-accounts', $account)->assertCreated();
    expect(PayoutAccount::query()->first()?->usable_from->isPast())->toBeTrue();
    $this->postJson('/v1/my-shop/payout-accounts', [...$account, 'phone' => '0197001133'])->assertCreated();
    expect(PayoutAccount::query()->where('is_default', true)->sole()->usable_from->diffInHours(now(), true))->toBeGreaterThan(23);
    expect(DB::table('messages_sent')->where('template', 'payout_changed')->count())->toBe(1);
    $this->postJson('/v1/my-shop/payout-accounts', $account)->assertTooManyRequests();
});

it('alerte quand la même pièce sert à deux personnes', function (): void {
    foreach (['Chez Afi', 'Chez Awa'] as $name) {
        $this->asUser();
        $this->postJson('/v1/my-shop', [...$this->shop, 'name' => $name])->assertCreated();
        sendIdentity($this, 41);
        $this->postJson('/v1/my-shop/payout-accounts', ['network' => 'mtn', 'phone' => '0197001122', 'holder_name' => 'Afi Dossou'])->assertCreated();
    }
    // La pièce d'une autre personne ne peut pas être utilisée
    $stolen = DB::table('files')->orderBy('id')->value('id');
    $this->postJson('/v1/my-shop/identity', ['file_id' => $stolen, 'full_name' => 'Awa', 'accept_terms' => true])->assertUnprocessable();
    $this->asGuest();
    $this->asStaff('verification');
    expect($this->getJson('/v1/team/shop-reviews')->json('data.*.same_document'))->toBe([['Chez Awa'], ['Chez Afi']]);
});

it('garde nos prix de livraison, met les siens, puis revient', function (): void {
    $this->asUser();
    $this->postJson('/v1/my-shop', $this->shop);
    $this->getJson('/v1/my-shop/delivery-prices')->assertJsonPath('source', 'platform')->assertJsonCount(4, 'models')->assertJsonPath('own', []);
    $prices = app(DeliveryPrices::class);
    $shop = Shop::query()->first();
    expect($prices->price($shop, 2900))->toBe(500)->and($prices->price($shop, 3001))->toBe(800)->and($prices->price($shop, 15001))->toBeNull();

    $this->putJson('/v1/my-shop/delivery-prices', ['tiers' => [['max_distance_m' => 5000, 'price' => 300], ['max_distance_m' => 5000, 'price' => 400]]])->assertUnprocessable();
    $this->putJson('/v1/my-shop/delivery-prices', ['tiers' => [['max_distance_m' => 5000, 'price' => 300], ['max_distance_m' => 9000, 'price' => 700]]])->assertOk();
    $this->patchJson('/v1/my-shop', ['max_delivery_distance_m' => 7000])->assertOk();
    $shop->refresh();
    expect($prices->price($shop, 4000))->toBe(300)->and($prices->price($shop, 7000))->toBe(700)->and($prices->price($shop, 7001))->toBeNull();
    $this->deleteJson('/v1/my-shop/delivery-prices')->assertOk();
    expect($prices->price($shop->refresh(), 4000))->toBe(800);
});

it('change les prix modèles sans effacer les anciens', function (): void {
    $this->asStaff('catalog');
    $this->getJson('/v1/team/cities')->assertForbidden();
    $this->asStaff('admin');
    $this->travel(1)->minutes();
    $this->putJson("/v1/team/cities/{$this->city}/delivery-tiers", ['tiers' => [['max_distance_m' => 3000, 'price' => 600], ['max_distance_m' => 6000, 'price' => 800]]])->assertOk();
    $tiers = collect($this->getJson('/v1/team/cities')->json('data'))->firstWhere('id', $this->city)['tiers'];
    expect($tiers)->toBe([['max_distance_m' => 3000, 'price' => 600], ['max_distance_m' => 6000, 'price' => 800]]);
    expect(DB::table('delivery_tiers')->where('city_id', $this->city)->count())->toBe(7);
    $id = $this->postJson('/v1/team/cities', ['name' => 'Porto-Novo'])->assertCreated()->json('id');
    $landmark = $this->postJson('/v1/team/landmarks', ['city_id' => $id, 'name' => 'Marché Ouando', 'latitude' => 6.5, 'longitude' => 2.61])->assertCreated()->json('id');
    $this->patchJson("/v1/team/landmarks/{$landmark}", ['is_active' => false])->assertOk();
    $this->getJson("/v1/team/landmarks?city_id={$id}&q=ouando")->assertJsonPath('data.0.is_active', false);
    $this->getJson('/v1/landmarks?q=ouando')->assertJsonCount(0, 'data');
    $this->patchJson("/v1/team/cities/{$id}", ['is_open' => false])->assertOk();
    $this->getJson('/v1/config')->assertOk()->assertJsonCount(2, 'cities')->assertJsonPath('app_name', 'Wadu');
});

it('suspend et rouvre une boutique', function (): void {
    $user = $this->asUser();
    $this->postJson('/v1/my-shop', $this->shop);
    $shop = Shop::query()->sole();
    $this->asGuest();
    $this->asStaff('admin');
    $this->postJson("/v1/team/shops/{$shop->id}/restore")->assertConflict();
    $shop->update(['status' => 'approved']);
    $this->postJson("/v1/team/shops/{$shop->id}/suspend", ['reason' => 'Plats jamais livrés'])->assertOk();
    expect($shop->refresh()->isPublic())->toBeFalse();
    $this->getJson('/v1/team/shops?q='.substr((string) $user->phone, -6))->assertJsonPath('data.0.status', 'suspended');
    $this->getJson('/v1/team/shops?q=afi')->assertJsonCount(1, 'data');
    $this->postJson("/v1/team/shops/{$shop->id}/restore")->assertOk();
    expect($shop->refresh()->isPublic())->toBeTrue();
});
