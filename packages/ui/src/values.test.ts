// @vitest-environment node
/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:10
 * @ Description: Montants, numéros, semaine, et contraste des couleurs dans les deux thèmes.
 */

import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import { money, nextRole, parseMoney, readablePhone, toE164, type DayRole } from './index.ts'

describe('montants', () => {
  it('écrit et relit les francs', () => {
    expect(money(4590)).toBe('4\u00A0590\u00A0F')
    expect(money(0)).toBe('0\u00A0F')
    expect(money(-1234567)).toBe('-1\u00A0234\u00A0567\u00A0F')
    expect(parseMoney('1 500 F')).toBe(1500)
    expect(parseMoney('')).toBeNull()
  })
})

describe('numéros', () => {
  it('accepte un numéro du Bénin et refuse un numéro incomplet', () => {
    expect(toE164('01 97 00 00 00')).toBe('+2290197000000')
    expect(toE164('0197')).toBeNull()
    expect(readablePhone('+2290197000000')).toBe('01 97 00 00 00')
  })
})

it('fait tourner le rôle d’un jour et revient au départ', () => {
  const seen: DayRole[] = []
  let role: DayRole = null
  for (let i = 0; i < 4; i++) seen.push((role = nextRole(role)))
  expect(seen).toEqual(['order', 'delivery', 'both', null])
})

describe('contraste', () => {
  const css = readFileSync(new URL('./style.css', import.meta.url), 'utf8')
  /** Lit les jetons d'un bloc CSS. */
  const tokens = (start: string) => Object.fromEntries([...css.slice(css.indexOf(start)).split('}')[0]!.matchAll(/--([\w-]+): (#\w{6})/g)].map((m) => [m[1], m[2]!]))
  const light = tokens(':root {')
  const themes = { clair: light, sombre: { ...light, ...tokens(":root[data-theme='dark']") } }
  /** Luminosité d'une couleur, selon la formule du W3C. */
  const luminance = (hex: string) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4)).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i]!, 0)
  const ratio = (a: string, b: string) => { const [x, y] = [luminance(a), luminance(b)].sort((m, n) => n - m) as [number, number]; return (x + 0.05) / (y + 0.05) }
  const pairs = [['ink', 'page'], ['ink', 'block'], ['soft', 'page'], ['soft', 'block'], ['link', 'page'], ['link', 'block'], ['on-action', 'action'], ['on-action', 'action-hover'], ['on-action', 'ok'], ['on-maize', 'maize'], ['error', 'page'], ['error', 'error-block'], ['ink', 'ok-block'], ['ink', 'wait-block'], ['ink', 'error-block']] as const

  for (const [name, theme] of Object.entries(themes)) {
    it.each(pairs)(`${name} : %s sur %s se lit bien`, (text, background) => {
      expect(ratio(theme[text]!, theme[background]!)).toBeGreaterThanOrEqual(4.5)
    })
  }
})
