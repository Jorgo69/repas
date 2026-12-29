/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:09
 * @ Description: Numéros de téléphone : vérification et écriture. Le Bénin est le pays par défaut.
 */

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
