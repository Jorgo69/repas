/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:37
 * @ Description: Une ligne d'argent à envoyer, la même pour un retrait et un remboursement.
 */
import type { TeamRefundsIndex200DataItem, TeamWithdrawalsIndex200DataItem } from '@repas/contracts'

export interface Payout {
  id: string
  reference: string
  status: TeamWithdrawalsIndex200DataItem['status'] | TeamRefundsIndex200DataItem['status']
  name: string
  detail: string
  /** Somme exacte à envoyer, frais déjà retirés */
  amount: number
  last4: string
  phone: string | null
  holder: string
  note: string | null
  is_mine: boolean
  created_at: string
}

const NETWORKS = { mtn: 'MTN', moov: 'Moov', celtiis: 'Celtiis' }
const CAUSES: Record<TeamRefundsIndex200DataItem['cause'], string> = {
  customer_cancel: 'annulée par le client', shop_cancel: 'annulée par la vendeuse', not_delivered: 'non livrée', late_payment: 'payée trop tard', double_payment: 'payée deux fois', wrong_payment: 'somme différente', claim: 'réclamation',
}

/** Retrait d'une vendeuse. */
export function fromWithdrawal(row: TeamWithdrawalsIndex200DataItem): Payout {
  return { ...row, detail: row.reference, amount: row.net_amount, holder: `${row.holder_name}, ${NETWORKS[row.network]}`, note: row.failure_reason ?? row.sent_reference }
}

/** Remboursement d'un client, sur le numéro de sa commande. */
export function fromRefund(row: TeamRefundsIndex200DataItem): Payout {
  return { ...row, detail: `${row.order_reference}, ${CAUSES[row.cause]}`, holder: row.name, note: row.failure_reason ?? row.sent_reference }
}
