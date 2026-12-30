/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:09
 * @ Description: Numéros de téléphone : vérification et écriture. Le Bénin est le pays par défaut.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 14:30
 */

import { keepDigits } from './digits.ts'
import { parsePhoneNumberFromString, type CountryCode } from 'libphonenumber-js'

/** Rend le numéro au format international (+229…), ou null s'il n'existe pas. */
export function toE164(text: string, country: CountryCode = 'BJ'): string | null {
  const parsed = parsePhoneNumberFromString(text, country)
  return parsed?.isValid() ? parsed.number : null
}

/** +2290197000000 devient « 01 97 00 00 00 », plus facile à relire. */
export function readablePhone(e164: string): string {
  return parsePhoneNumberFromString(e164)?.formatNational() ?? e164
}

/** Chiffres d'un numéro béninois, sans l'indicatif collé devant (+229 ou 00229). Dix au plus. */
export function beninDigits(text: string): string {
  const digits = keepDigits(text)
  // Dix chiffres peuvent finir d'être tapés sans qu'on y voie un indicatif : seul un texte plus long en porte un
  const local = digits.length > 10 || text.trim().startsWith('+') ? digits.replace(/^(00)?229/, '') : digits
  return local.slice(0, 10)
}

/** « 0197000000 » devient « 01 97 00 00 00 ». */
export function pairs(digits: string): string {
  return digits.replace(/(\d{2})(?=\d)/g, '$1 ')
}
