/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:38
 * @ Description: Dates en français, toujours à l'heure du Bénin, même si le téléphone est ailleurs.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 11:26
 */

const ZONE = 'Africa/Porto-Novo'
const format = (options: Intl.DateTimeFormatOptions) => new Intl.DateTimeFormat('fr-FR', { timeZone: ZONE, ...options })
const day = format({ weekday: 'long' })
const fullDay = format({ weekday: 'long', day: 'numeric', month: 'long' })
const shortDay = format({ weekday: 'short' })
const shortDate = format({ day: 'numeric', month: 'short' })
const clock = format({ hour: 'numeric', minute: '2-digit', hourCycle: 'h23' })
const isoDay = new Intl.DateTimeFormat('en-CA', { timeZone: ZONE })

/** « 18 h » ou « 12 h 30 ». */
export function sayHour(iso: string): string {
  const [hour, minute] = clock.format(new Date(iso)).split(/\D+/)
  return minute === '00' ? `${Number(hour)} h` : `${Number(hour)} h ${minute}`
}

/** « samedi 9 janvier ». Accepte aussi une date seule. */
export function sayDay(iso: string): string {
  return fullDay.format(new Date(iso.length === 10 ? `${iso}T12:00:00Z` : iso))
}

/** Un jour à toucher : « sam. » au-dessus de « 2 janv. ». */
export function dayChoice(date: string): { value: string; name: string; date: string } {
  const at = new Date(`${date}T12:00:00Z`)
  return { value: date, name: shortDay.format(at), date: shortDate.format(at) }
}

/** Dans la semaine : « vendredi 18 h ». Plus loin, avec la date. */
export function sayMoment(iso: string, now = Date.now()): string {
  const near = Math.abs(new Date(iso).getTime() - now) < 6 * 86_400_000
  return `${(near ? day : fullDay).format(new Date(iso))}${near ? '' : ','} ${sayHour(iso)}`
}

/** Commandes fermées dans moins d'un jour : c'est le moment de le dire. */
export function closesSoon(iso: string, now = Date.now()): boolean {
  const left = new Date(iso).getTime() - now
  return left > 0 && left < 86_400_000
}

/** « samedi 9 janvier, 12 h à 15 h ». */
export function saySlot(slot: { starts_at: string; ends_at: string }): string {
  return `${sayDay(slot.starts_at)}, ${sayHour(slot.starts_at)} à ${sayHour(slot.ends_at)}`
}

/** Majuscule au début : « Samedi 9 janvier ». */
export function capital(text: string): string {
  return text.charAt(0).toUpperCase() + text.slice(1)
}

/** Jour au Bénin, « 2027-01-09 ». */
export function dayOf(iso: string): string {
  return isoDay.format(new Date(iso))
}

/** Heure tapée (« 2027-01-09 », « 12:00 ») vers une date exacte. Le Bénin est à UTC+1 toute l'année. */
export function fromLocal(date: string, time: string): string {
  return new Date(`${date}T${time}:00+01:00`).toISOString()
}

/** Date exacte vers les deux champs à taper. */
export function toLocal(iso: string): { date: string; time: string } {
  const [hour, minute] = clock.format(new Date(iso)).split(/\D+/)
  return { date: dayOf(iso), time: `${hour!.padStart(2, '0')}:${minute}` }
}
