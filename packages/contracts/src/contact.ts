/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:42
 * @ Description: Trouve un numéro, un email ou un lien pendant la frappe. Même règle que l'API (ContactDetector.php), vérifiée sur les mêmes cas.
 */

const MIN_DIGITS = 8
const WORDS: Record<string, number> = {
  zero: 0, un: 1, une: 1, deux: 2, trois: 3, quatre: 4, cinq: 5, six: 6, sept: 7, huit: 8, neuf: 9, dix: 10, onze: 11, douze: 12, treize: 13,
  quatorze: 14, quinze: 15, seize: 16, vingt: 20, vingts: 20, trente: 30, quarante: 40, cinquante: 50, soixante: 60,
}
const WORD = Object.keys(WORDS).join('|')
const LINKS = /(https?:\/\/|www\.|wa\.me|whatsapp\.com|t\.me\/|telegram\.(me|org)|m\.me\/|messenger\.com|facebook\.com|fb\.(com|me)|instagram\.com|tiktok\.com|snapchat\.com)/u

export type ContactKind = 'phone' | 'email' | 'link'

/** Valeur d'un chiffre de n'importe quel alphabet : on recule jusqu'au zéro de sa série. */
function digitValue(char: string): string {
  const code = char.codePointAt(0)!
  let zero = code
  while (code - zero < 9 && /\p{Nd}/u.test(String.fromCodePoint(zero - 1))) zero--
  return String(code - zero)
}

/** Une seule écriture : minuscules sans accents, chiffres ramenés à 0-9, signes invisibles enlevés. */
function plain(text: string): string {
  return text.normalize('NFKC').replace(/\uFE0F|\u20E3|\u200B|\u200C|\u200D|\u2060|\uFEFF/gu, '').replace(/[^\P{Nd}0-9]/gu, digitValue).toLowerCase().normalize('NFD').replace(/\p{Mn}/gu, '')
}

/** Adresse email, même écrite « arobase » ou « (at) ». */
function hasEmail(text: string): boolean {
  const at = text.replace(/\s*[([]\s*(at|arobase)\s*[)\]]\s*|\s+arobase\s+/gu, '@')
  if (!at.includes('@')) return false
  return /[a-z0-9._%+-]+\s*@\s*[a-z0-9-]+(\s*\.\s*[a-z0-9-]+)*\s*\.\s*[a-z]{2,}/u.test(at.replace(/\s*[([]\s*(dot|point)\s*[)\]]\s*|\s+(dot|point)\s+/gu, '.'))
}

/** Prend le premier nombre, « dix-sept » compris. */
function take(values: number[]): number {
  const value = values.shift()!
  return value === 10 && values[0]! >= 7 && values[0]! <= 9 ? value + values.shift()! : value
}

/** Assemble les nombres à la française : « quatre-vingt-dix-sept » devient 97. */
function compose(values: number[]): string {
  const out: number[] = []
  while (values.length) {
    let value = take(values)
    if (value === 4 && values[0] === 20) {
      values.shift()
      value = 80
    }
    const next = values[0] ?? 0
    const joins = (value === 60 || value === 80) ? next >= 1 && next <= 16 : [20, 30, 40, 50].includes(value) && next >= 1 && next <= 9
    out.push(joins ? value + take(values) : value)
  }
  return out.join(' ')
}

/** Vrai jour du calendrier. */
function isDate(day: number, month: number, year: number): boolean {
  const date = new Date(Date.UTC(year, month - 1, day))
  return date.getUTCMonth() === month - 1 && date.getUTCDate() === day
}

/** Enlève les nombres permis (prix, dates, heures), puis écrit en chiffres ce qui était en lettres. */
function digits(text: string): string {
  let out = text
    .replace(/(\d(?:[\d\s.]*\d)?)\s*(f\s*cfa|fcfa|cfa|xof|francs?|frs?|f)\b/gu, (all: string, amount: string) => (amount.replace(/\D/g, '').length <= 7 && !amount.startsWith('0') ? ' x ' : all))
    .replace(/\b(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})\b/gu, (all: string, d: string, m: string, y: string) => (isDate(+d, +m, +y) ? ' x ' : all))
    .replace(/\b(\d{1,2})\s*[h:]\s*(\d{2})\b/gu, (all: string, h: string, m: string) => (+h <= 23 && +m <= 59 ? ' x ' : all))
    .replace(/\d+(?:[\s,;/.-]+\d+)*/gu, (all) => (all.split(/\D+/).every((n) => /^[1-9]\d{2,4}$/.test(n) && +n % 50 === 0) ? ' x ' : all))
    .replace(new RegExp(`\\b(?:${WORD})(?:[\\s,-]+(?:et[\\s-]+)?(?:${WORD}))*\\b`, 'gu'), (all) => ` ${compose((all.match(/[a-z]+/g) ?? []).filter((w) => w in WORDS).map((w) => WORDS[w]!))} `)
    .replace(/(?<=\d[\s.-])[oil]{2}(?=[\s.-]\d)/gu, (all) => all.replaceAll('o', '0').replace(/[il]/g, '1'))
  for (let before = ''; before !== out;) {
    before = out
    out = out.replace(/(?<=\d)[oil](?![a-z])|(?<![a-z])[oil](?=\d)/gu, (letter) => (letter === 'o' ? '0' : '1'))
  }
  return out
}

/** Rend ce qui a été trouvé, ou null. */
export function findContact(text: string): ContactKind | null {
  const written = plain(text)
  if (LINKS.test(written)) return 'link'
  if (hasEmail(written)) return 'email'
  const runs = digits(written).match(/\d(?:[^\p{L}\d\n]{0,3}\d)*/gu) ?? []
  return runs.some((run) => run.replace(/\D/g, '').length >= MIN_DIGITS) ? 'phone' : null
}

/** Phrase à montrer sous un champ public, ou null. */
export function contactWarning(text: string): string | null {
  return findContact(text) ? 'Enlevez le numéro, l’email ou le lien.' : null
}
