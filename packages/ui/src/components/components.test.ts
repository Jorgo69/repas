/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:10
 * @ Description: Comportement des composants : un seul envoi, limites, erreurs annoncées, semaine.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 21:32
 */

import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'
import { UiButton, UiChoice, UiCodeInput, UiCounter, UiDialog, UiDishRow, UiInput, UiMoneyInput, UiPhoneInput, UiPill, UiSelect, UiTable, UiToaster, UiWeekBand, hideToast, showToast } from '../index.ts'

it('n’envoie qu’une fois, même avec trois appuis', async () => {
  let finish = () => {}
  const action = vi.fn(() => new Promise<void>((resolve) => (finish = resolve)))
  const button = mount(UiButton, { props: { action }, slots: { default: 'Payer' } })
  await button.trigger('click'); await button.trigger('click'); await button.trigger('click')
  expect(action).toHaveBeenCalledTimes(1)
  expect(button.attributes('aria-busy')).toBe('true')
  finish(); await flushPromises()
  expect(button.attributes('disabled')).toBeUndefined()
})

it('redevient utilisable après une erreur', async () => {
  const button = mount(UiButton, { props: { action: () => Promise.reject(new Error('réseau')) }, global: { config: { errorHandler: () => {} } } })
  await button.trigger('click'); await flushPromises()
  expect(button.attributes('disabled')).toBeUndefined()
})

it('relie l’erreur au champ et l’annonce', () => {
  const field = mount(UiInput, { props: { label: 'Nom', error: 'Écrivez un nom.' } })
  const input = field.get('input')
  expect(input.attributes('aria-invalid')).toBe('true')
  expect(field.get('[role=alert]').attributes('id')).toBe(input.attributes('aria-describedby'))
  expect(field.get('label').attributes('for')).toBe(input.attributes('id'))
})

it('rend un nombre pour un prix et un numéro international', async () => {
  const price = mount(UiMoneyInput, { props: { label: 'Prix' } })
  await price.get('input').setValue('12500')
  expect(price.emitted('update:modelValue')?.at(-1)).toEqual([12500])
  const phone = mount(UiPhoneInput, { props: { label: 'Téléphone' } })
  await phone.get('input').setValue('01 97 00 00 00')
  expect(phone.emitted('update:modelValue')?.at(-1)).toEqual(['+2290197000000'])
})

it('accepte un code collé avec des espaces et prévient quand il est complet', async () => {
  const code = mount(UiCodeInput)
  await code.get('input').setValue('482 716')
  expect(code.emitted('complete')).toEqual([['482716']])
})

it('prévient dès le dernier chiffre quand le formulaire tient la valeur', async () => {
  const code = mount(UiCodeInput, { props: { modelValue: '' } })
  await code.get('input').setValue('482716')
  expect(code.emitted('complete')).toEqual([['482716']])
})

it('garde le compteur dans ses limites', async () => {
  const counter = mount(UiCounter, { props: { label: 'Quantité', min: 1, max: 3, modelValue: 3, 'onUpdate:modelValue': (v: number | undefined) => counter.setProps({ modelValue: v }) } })
  expect(counter.get('[aria-label^=Plus]').attributes('disabled')).toBeDefined()
  await counter.get('input').setValue('99'); await counter.get('input').trigger('change')
  expect(counter.props('modelValue')).toBe(3)
  await counter.get('[aria-label^=Moins]').trigger('click')
  expect(counter.props('modelValue')).toBe(2)
})

it('change le rôle d’un jour, sauf en lecture seule', async () => {
  const days = ['order', null, null, null, null, 'delivery', null] as const
  const band = mount(UiWeekBand, { props: { modelValue: [...days] } })
  await band.get('button').trigger('click')
  expect((band.emitted('update:modelValue')?.[0]?.[0] as unknown[])[0]).toBe('delivery')
  const fixed = mount(UiWeekBand, { props: { modelValue: [...days], readonly: true } })
  expect(fixed.find('button').exists()).toBe(false)
  expect(fixed.get('[role=img]').attributes('aria-label')).toBe('Lundi : on commande')
})

it('coche plusieurs options dans une même liste', async () => {
  const choice = mount(UiChoice, { props: { label: 'Œuf', value: 'egg', modelValue: ['fish'] } })
  await choice.get('input').setValue(true)
  expect(choice.emitted('update:modelValue')?.[0]).toEqual([['fish', 'egg']])
})

it('ouvre la liste, retient le choix et se ferme', async () => {
  const select = mount(UiSelect, { props: { label: 'Catégorie', options: [{ value: 'riz', label: 'Plats de riz' }, { value: 'mais', label: 'Pâtes de maïs' }] }, attachTo: document.body })
  await select.get('button').trigger('click'); await flushPromises()
  const inputs = document.querySelectorAll<HTMLInputElement>('[role=dialog] input')
  expect(inputs).toHaveLength(2)
  inputs[1]!.click(); await flushPromises()
  expect(select.emitted('update:modelValue')?.[0]).toEqual(['mais'])
  expect(document.querySelector('[role=dialog]')).toBeNull()
  select.unmount()
})

it('nomme la fenêtre de confirmation', async () => {
  const dialog = mount(UiDialog, { props: { open: true, title: 'Annuler cette vente ?' }, attachTo: document.body })
  await flushPromises()
  const box = document.querySelector('[role=dialog]')!
  expect(document.getElementById(box.getAttribute('aria-labelledby')!)?.textContent).toBe('Annuler cette vente ?')
  dialog.unmount()
})

it('montre ce qu’il reste seulement quand c’est utile', () => {
  const row = (left: number) => mount(UiDishRow, { props: { name: 'Atassi', price: 1500, left } }).text()
  expect(row(8)).toContain('Il en reste 8')
  expect(row(40)).not.toContain('reste')
  expect(row(0)).toContain('Épuisé')
})

it('écrit l’état en toutes lettres', () => expect(mount(UiPill, { props: { state: 'on_the_way' } }).text()).toBe('En route'))

it('remplit le tableau', () => {
  const table = mount(UiTable<{ id: string; shop: string }>, { props: { caption: 'Retraits', columns: [{ key: 'shop', label: 'Boutique', value: (r) => r.shop }], rows: [{ id: '1', shop: 'Chez Afi' }] } })
  expect(table.get('td').text()).toBe('Chez Afi')
})

it('propose d’annuler, puis disparaît', async () => {
  const action = vi.fn()
  const toaster = mount(UiToaster)
  showToast({ text: 'Semaine sautée', actionLabel: 'Annuler', action }); await flushPromises()
  await toaster.get('button').trigger('click')
  expect(action).toHaveBeenCalledOnce()
  expect(toaster.text()).toBe('')
  hideToast()
})
