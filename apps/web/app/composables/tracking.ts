/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:08
 * @ Description: Mots de chaque étape d'une commande, pour le client.
 */

export type OrderStatus = 'to_pay' | 'expired' | 'paid' | 'preparing' | 'on_the_way' | 'ready_for_pickup' | 'delivered' | 'customer_absent' | 'cancelled'

export const ORDER_WORDS: Record<OrderStatus, string> = {
  to_pay: 'À payer', expired: 'Temps de paiement passé', paid: 'Payée', preparing: 'En préparation', on_the_way: 'En route', ready_for_pickup: 'Prête, venez la chercher', delivered: 'Reçue', customer_absent: 'Vous étiez absent', cancelled: 'Annulée',
}

/** Les étapes à montrer : celles passées avec leur heure, puis celles qui restent. */
export function orderTimeline(mode: 'pickup' | 'delivery', status: OrderStatus, steps: readonly { status: string; at: string }[]): { label: string; done: boolean; when?: string }[] {
  const path: OrderStatus[] = ['paid', 'preparing', mode === 'delivery' ? 'on_the_way' : 'ready_for_pickup', 'delivered']
  const reached = path.indexOf(status)
  return path.map((step, i) => {
    const at = steps.findLast((one) => one.status === step)?.at
    return { label: ORDER_WORDS[step], done: i <= reached, when: i <= reached && at ? sayMoment(at) : undefined }
  })
}
