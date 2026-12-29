<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:01
 *
 * @ Description: Back-office : comptes à valider, boutiques, suspension.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Shops\Controllers;

use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use App\Modules\Orders\Services\Cancellation;
use App\Modules\Shops\Commands\DecideShopReview;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Queries\ListShopReviews;
use App\Modules\Shops\Services\ShopAccess;
use App\Shared\Audit\Audit;
use App\Shared\Bus\CommandBus;
use App\Shared\Bus\QueryBus;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TeamShopController
{
    /**
     * Comptes à valider.
     *
     * @response array{data: list<array{id: string, sent_at: string, shop: array{id: string, name: string, city: string, place: string, landmark: string|null}, person: array{name: string|null, phone: string|null, email: string|null}, payout: array{network: string, phone: string, holder_name: string}|null, same_document: list<string>, history: list<array{result: string, reason: string|null}>}>}
     */
    public function reviews(QueryBus $queries): JsonResponse
    {
        return new JsonResponse(['data' => $queries->dispatch(new ListShopReviews)]);
    }

    /**
     * Ouvre la pièce. Chaque ouverture est notée.
     *
     * @response array{url: string}
     */
    public function document(string $id, Photos $photos, Audit $audit): JsonResponse
    {
        $review = DB::table('shop_reviews_by_team')->where('id', $id)->first() ?? throw new ApiException(ErrorCode::NotFound);
        $audit->record('identity.viewed', 'shop', (string) $review->shop_id);

        return new JsonResponse(['url' => $photos->privateUrl(StoredFile::query()->findOrFail((string) $review->id_document_file_id))]);
    }

    /**
     * Valide, demande une correction ou refuse.
     *
     * @response array{saved: true}
     */
    public function decide(Request $request, CommandBus $commands, string $id): JsonResponse
    {
        /** @var array{result: 'approved'|'to_fix'|'refused', reason?: string|null} $data */
        $data = $request->validate(['result' => 'required|in:approved,to_fix,refused', 'reason' => 'required_if:result,to_fix,refused|nullable|string|min:3|max:200']);
        $commands->dispatch(new DecideShopReview($id, $data['result'], $data['reason'] ?? null, (string) $request->user('staff')?->getAuthIdentifier()));

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Boutiques, par nom ou par numéro.
     *
     * @response array{data: list<array{id: string, name: string, slug: string, city: string, status: 'incomplete'|'to_review'|'to_fix'|'approved'|'refused'|'suspended', status_reason: string|null, person: string|null, phone: string|null}>}
     */
    public function index(Request $request): JsonResponse
    {
        $text = trim((string) ($request->validate(['q' => 'nullable|string|max:60'])['q'] ?? ''));
        $like = '%'.addcslashes($text, '%_\\').'%';
        $digits = preg_replace('/\D/', '', $text);
        $shops = Shop::query()->with(['city', 'user'])->when($text !== '', static fn ($q) => $q->where(static fn ($or) => $or->where('name', 'ilike', $like)
            ->when(strlen((string) $digits) >= 4, static fn ($phone) => $phone->orWhereHas('user', static fn ($user) => $user->where('phone', 'like', '%'.$digits.'%')))))
            ->orderByDesc('id')->limit(50)->get();

        return new JsonResponse(['data' => $shops->map(static fn (Shop $shop): array => ['id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug, 'city' => $shop->city->name, 'status' => $shop->status->value, 'status_reason' => $shop->status_reason, 'person' => $shop->user->name, 'phone' => $shop->user->phone])->all()]);
    }

    /**
     * Ce qu'une suspension toucherait.
     *
     * @response array{orders: int, amount: int, is_soon: bool, open_sales: int}
     */
    public function impact(Cancellation $cancellation, string $id): JsonResponse
    {
        return new JsonResponse([...$cancellation->impact(['shop_id' => $id]), 'open_sales' => DB::table('sales')->where('shop_id', $id)->whereIn('status', ['open', 'paused'])->count()]);
    }

    /**
     * Suspend une boutique. Ses commandes payées continuent, ou sont annulées et remboursées.
     *
     * @response array{saved: true}
     */
    public function suspend(Request $request, ShopAccess $access, Cancellation $cancellation, string $id): JsonResponse
    {
        $data = $request->validate(['reason' => 'required|string|min:3|max:200', 'cancel_orders' => 'nullable|boolean']);
        $access->suspend(Shop::query()->findOrFail($id), $data['reason']);
        if ($data['cancel_orders'] ?? false) {
            // Les clients ne lisent pas la raison donnée à la vendeuse
            $cancellation->wholeShop($id, 'La boutique est fermée.', (string) $request->user('staff')?->getAuthIdentifier());
        }

        return new JsonResponse(['saved' => true]);
    }

    /**
     * Rouvre une boutique suspendue.
     *
     * @response array{saved: true}
     */
    public function restore(ShopAccess $access, string $id): JsonResponse
    {
        $access->restore(Shop::query()->findOrFail($id));

        return new JsonResponse(['saved' => true]);
    }
}
