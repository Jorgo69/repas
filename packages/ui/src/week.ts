/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:09
 * @ Description: Les jours de la semaine, du lundi au dimanche, et leurs deux rôles : commander, recevoir.
 */

export type DayRole = 'order' | 'delivery' | 'both' | null
export const DAYS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'] as const

/** Rôle suivant quand on appuie sur un jour : rien, commande, livraison, les deux, rien. */
export function nextRole(role: DayRole): DayRole {
  const order: DayRole[] = [null, 'order', 'delivery', 'both']
  return order[(order.indexOf(role) + 1) % order.length] ?? null
}

/** Mot affiché sous la lettre du jour. */
export function roleLabel(role: DayRole): string {
  return role === 'order' ? 'oui' : role === 'delivery' ? 'livré' : role === 'both' ? 'les 2' : ''
}

/** Phrase lue par un lecteur d'écran. */
export function roleSentence(role: DayRole): string {
  return role === 'order' ? 'on commande' : role === 'delivery' ? 'on reçoit' : role === 'both' ? 'on commande et on reçoit' : 'rien'
}
