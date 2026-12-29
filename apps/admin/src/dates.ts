/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:25
 * @ Description: Dates affichées à l'heure du Bénin.
 */

/** « 29 décembre 2026 à 21:02 ». */
export function fullDate(iso: string): string {
  return new Date(iso).toLocaleString('fr-FR', { timeZone: 'Africa/Porto-Novo', dateStyle: 'long', timeStyle: 'short' })
}
