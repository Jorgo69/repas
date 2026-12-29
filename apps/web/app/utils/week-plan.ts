/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:38
 * @ Description: Passe de la bande des sept jours à une semaine type, et retour.
 */

import type { DayRole } from '@repas/ui'

export interface WeekDays { opens_day: number; closes_day: number; deliveries: number[] }

/** Lit les sept jours. Rend une phrase quand quelque chose manque. */
export function readWeek(roles: readonly DayRole[]): WeekDays | string {
  const orders = roles.map((role) => role === 'order' || role === 'both')
  const received = roles.flatMap((role, i) => (role === 'delivery' || role === 'both' ? [i + 1] : []))
  if (!orders.includes(true)) return 'Choisissez les jours où on commande.'
  if (!received.length) return 'Choisissez au moins un jour où on reçoit.'
  // Un début est un jour de commande dont la veille n'en est pas un
  const starts = orders.flatMap((order, i) => (order && !orders[(i + 6) % 7] ? [i + 1] : []))
  if (starts.length > 1) return 'Les jours de commande doivent se suivre.'
  const opens = starts[0] ?? 1
  const count = orders.filter(Boolean).length
  const closes = ((opens - 1 + count - 1) % 7) + 1
  return { opens_day: opens, closes_day: closes, deliveries: received.map((day) => (day - closes + 7) % 7).sort((a, b) => a - b) }
}

/** Écrit les sept jours d'une semaine type existante. */
export function writeWeek(plan: { opens_day: number; closes_day: number; slots: readonly { days_after_closing: number }[] }): DayRole[] {
  const roles: DayRole[] = Array.from({ length: 7 }, () => null)
  for (let i = plan.opens_day - 1; ; i = (i + 1) % 7) {
    roles[i] = 'order'
    if (i === plan.closes_day - 1) break
  }
  for (const slot of plan.slots) {
    const i = (plan.closes_day - 1 + slot.days_after_closing) % 7
    roles[i] = roles[i] === 'order' || roles[i] === 'both' ? 'both' : 'delivery'
  }
  return roles
}
