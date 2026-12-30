/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 14:13
 * @ Description: Garde les chiffres d'un texte tapé, et rien d'autre.
 */

/** Les chiffres seulement. */
export function keepDigits(text: string): string {
  return text.replace(/\D/g, '')
}

/** Un nombre à virgule : des chiffres et une seule virgule, même tapée comme un point. */
export function keepDecimal(text: string): string {
  const [whole = '', ...rest] = text.replace(/\./g, ',').replace(/[^\d,]/g, '').split(',')
  return rest.length ? `${whole},${rest.join('')}` : whole
}
