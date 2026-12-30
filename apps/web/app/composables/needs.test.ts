/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 14:51
 * @ Description: Ce qui manque : silence au départ, message en quittant ou en sautant un champ, résumé à l'envoi.
 */

import { afterEach, beforeEach, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { isEmail, useNeeds, type Need } from './needs'

/** Trois choses demandées, aucune remplie. */
const three = () => ref<Need[]>([
  { key: 'day', name: 'le jour', text: 'Choisissez un jour.', ok: false },
  { key: 'name', name: 'votre nom', text: 'Donnez votre nom.', ok: false },
  { key: 'phone', name: 'votre numéro', text: 'Donnez votre numéro.', ok: false },
])
/** Un faux élément placé dans un champ. */
class Fake { constructor(private key: string) {} closest() { return { dataset: { champ: this.key } } } }
const focus = (target: string, relatedTarget: string | null = null) => ({ target: new Fake(target), relatedTarget: relatedTarget && new Fake(relatedTarget) }) as unknown as FocusEvent

beforeEach(() => { vi.useFakeTimers(); vi.stubGlobal('Element', Fake) })
afterEach(() => { vi.useRealTimers(); vi.unstubAllGlobals() })

it('ne dit rien au départ, puis signale le champ quitté vide', () => {
  const list = three()
  const needs = useNeeds(list)
  expect(needs.error('day')).toBeNull()
  needs.leave(focus('day', 'day')); vi.runAllTimers()
  expect(needs.error('day')).toBeNull()
  needs.leave(focus('day')); vi.runAllTimers()
  expect([needs.error('day'), needs.error('name'), needs.summary.value]).toEqual(['Choisissez un jour.', null, null])
  list.value[0]!.ok = true
  expect(needs.error('day')).toBeNull()
})

it('signale ce qui a été sauté dès qu’on va plus bas', () => {
  const needs = useNeeds(three())
  needs.enter(focus('phone')); vi.runAllTimers()
  expect([needs.error('day'), needs.error('name'), needs.error('phone')]).toEqual(['Choisissez un jour.', 'Donnez votre nom.', null])
})

it('résume tout à l’envoi, puis laisse passer', async () => {
  const list = three()
  const needs = useNeeds(list)
  vi.stubGlobal('document', { querySelector: () => null })
  expect(await needs.check()).toBe(false)
  expect(needs.summary.value).toBe('Il manque : le jour, votre nom, votre numéro.')
  for (const one of list.value) one.ok = true
  expect([await needs.check(), needs.summary.value]).toEqual([true, null])
  needs.reset(); list.value[0]!.ok = false
  expect(needs.error('day')).toBeNull()
})

it('reconnaît un email', () => {
  expect(['afi@exemple.com', ' afi@exemple.bj ', 'afi@', 'afi@exemple', 'a b@exemple.com'].map(isEmail)).toEqual([true, true, false, false, false])
})
