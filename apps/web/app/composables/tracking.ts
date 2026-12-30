/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:08
 * @ Description: Mots de chaque étape d'une commande, pour le client.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 11:26
 */

import { STATES } from '@repas/ui'
import type { Component } from 'vue'

export type OrderStatus = 'to_pay' | 'expired' | 'paid' | 'preparing' | 'on_the_way' | 'ready_for_pickup' | 'delivered' | 'customer_absent' | 'cancelled'

export const ORDER_WORDS: Record<OrderStatus, string> = {
  to_pay: 'À payer', expired: 'Temps de paiement passé', paid: 'Payée', preparing: 'En préparation', on_the_way: 'En route', ready_for_pickup: 'Prête, venez la chercher', delivered: 'Reçue', customer_absent: 'Vous étiez absent', cancelled: 'Annulée',
}

/** Les étapes à montrer : celles passées avec leur heure, puis celles qui restent. */
export function orderTimeline(mode: 'pickup' | 'delivery', status: OrderStatus, steps: readonly { status: string; at: string }[]): { label: string; done: boolean; when?: string; icon: Component }[] {
  const path: OrderStatus[] = ['paid', 'preparing', mode === 'delivery' ? 'on_the_way' : 'ready_for_pickup', 'delivered']
  const reached = path.indexOf(status)
  return path.map((step, i) => {
    const at = steps.findLast((one) => one.status === step)?.at
    return { label: ORDER_WORDS[step], icon: STATES[step].icon, done: i <= reached, when: i <= reached && at ? sayMoment(at) : undefined }
  })
}

/** Ce qui se passe maintenant, en une phrase. Rien à dire quand la page l'explique déjà. */
export function orderNews(order: { status: OrderStatus; shop: { name: string }; slot: { starts_at: string } }): string | null {
  const NEWS: Partial<Record<OrderStatus, string>> = {
    paid: `${order.shop.name} cuisine pour ${sayDay(order.slot.starts_at)}.`,
    preparing: 'Votre plat est en cuisine.',
    on_the_way: 'Le livreur arrive. Gardez votre téléphone près de vous.',
    delivered: 'Bon appétit !',
  }
  return NEWS[order.status] ?? null
}
