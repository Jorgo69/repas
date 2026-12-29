/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:37
 * @ Description: Vérifie la ligne commune aux retraits et aux remboursements.
 */
import { describe, expect, it } from 'vitest'
import { fromRefund, fromWithdrawal } from './payouts'

const base = { id: '1', reference: 'RT-1', name: 'Chez Afi', last4: '2233', phone: null, is_mine: false, failure_reason: null, sent_reference: null, created_at: '2027-01-06T09:00:00Z' }

describe('argent à envoyer', () => {
  it('montre la somme sans les frais pour un retrait', () => {
    expect(fromWithdrawal({ ...base, status: 'requested', amount: 5000, fee_amount: 100, net_amount: 4900, network: 'mtn', holder_name: 'Afi Dossou' })).toMatchObject({ amount: 4900, holder: 'Afi Dossou, MTN', detail: 'RT-1' })
  })
  it('dit pourquoi un client est remboursé, et la raison d’un envoi raté', () => {
    expect(fromRefund({ ...base, status: 'to_retry', order_reference: 'WD-7', cause: 'late_payment', amount: 2083, failure_reason: 'Numéro éteint' })).toMatchObject({ detail: 'WD-7, payée trop tard', note: 'Numéro éteint', holder: 'Chez Afi' })
  })
})
