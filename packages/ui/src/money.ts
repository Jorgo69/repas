/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:09
 * @ Description: Écrit et lit les montants en francs CFA : toujours des entiers, sans centimes.
 */

/** 4590 devient « 4 590 F », avec des espaces qui ne se coupent pas en fin de ligne. */
export function money(amount: number): string {
  return `${digits(amount)}\u00A0F`
}

/** 4590 devient « 4 590 ». */
export function digits(amount: number): string {
  return String(Math.trunc(amount)).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00A0')
}

/** Lit ce qu'une personne a tapé : « 1 500 F » donne 1500, un champ vide donne null. */
export function parseMoney(text: string): number | null {
  const only = text.replace(/\D/g, '').slice(0, 9)
  return only ? Number(only) : null
}
