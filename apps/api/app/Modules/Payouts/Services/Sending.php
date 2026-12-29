<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 23:34
 *
 * @ Description: Écrit un envoi d'argent fait à la main, avec sa preuve et son vrai coût.
 */

declare(strict_types=1);

namespace App\Modules\Payouts\Services;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Models\StoredFile;
use App\Modules\Money\Enums\AccountType;
use App\Modules\Money\Enums\MoveReason;
use App\Modules\Money\Services\Ledger;
use App\Modules\Payouts\Models\Refund;
use App\Modules\Payouts\Models\Withdrawal;
use App\Shared\Errors\ApiException;
use App\Shared\Errors\ErrorCode;
use Illuminate\Support\Facades\DB;

/** Partagé par les retraits et les remboursements : mêmes règles, mêmes preuves. */
final class Sending
{
    public function __construct(private readonly Ledger $ledger) {}

    /** Numéro lisible d'un envoi. */
    public function reference(string $prefix): string
    {
        return sprintf('%s-%s-%06d', $prefix, now()->format('Y'), (int) DB::selectOne("SELECT nextval('payout_numbers') AS n")->n);
    }

    /**
     * Colonnes à écrire sur la demande envoyée.
     *
     * @param  array{paid_from: string, sent_reference: string, proof_file_id: string, send_cost: int}  $data
     * @return array<string, mixed>
     *
     * @throws ApiException 422 preuve inconnue, 409 prise par une autre personne
     */
    public function values(Withdrawal|Refund $payout, array $data, string $staffId): array
    {
        $this->mustBeMine($payout, $staffId);
        if (StoredFile::query()->where('purpose', FilePurpose::Proof)->whereNull('user_id')->whereKey($data['proof_file_id'])->doesntExist()) {
            throw ApiException::field('proof_file_id', 'Ajoutez la preuve de l’envoi.');
        }

        return ['paid_from' => $data['paid_from'], 'sent_reference' => trim($data['sent_reference']), 'proof_file_id' => $data['proof_file_id'], 'send_cost' => $data['send_cost'], 'sent_at' => now(), 'failure_reason' => null];
    }

    /**
     * Efface la dette et fait sortir l'argent. Un envoi plus cher ou moins cher que prévu se retrouve dans notre part.
     *
     * @param  array{0: AccountType, 1: string|null}  $debt  compte de la dette, boutique
     * @param  array<string, string>  $links
     */
    public function write(MoveReason $reason, string $key, array $debt, int $due, int $net, string $from, int $cost, array $links, string $staffId): void
    {
        $this->ledger->write($reason, $key, [
            [$debt[0], $due, $debt[1]], [AccountType::from($from), -$net - $cost], [AccountType::Commission, $net + $cost - $due],
        ], [...$links, 'staff_id' => $staffId]);
    }

    /** Seule la personne qui a pris la demande la termine : rien n'est envoyé deux fois. */
    public function mustBeMine(Withdrawal|Refund $payout, string $staffId): void
    {
        if ($payout->status->value !== 'taken') {
            throw new ApiException(ErrorCode::WrongStep);
        }
        if ($payout->taken_by_staff_id !== $staffId) {
            throw new ApiException(ErrorCode::AlreadyTaken);
        }
    }
}
