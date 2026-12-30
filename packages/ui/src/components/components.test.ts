/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:10
 * @ Description: Comportement des composants : un seul envoi, limites, erreurs annoncées, semaine.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 14:30
 */

import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'
import { UiButton, UiChoice, UiCodeInput, UiCounter, UiDayPicker, UiDialog, UiDishCard, UiDishRow, UiInput, UiMoneyInput, UiPhoneInput, UiPill, UiSelect, UiTable, UiToaster, UiWeekBand, currentTheme, hideToast, setTheme, showToast, themeScript } from '../index.ts'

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

it('présente un plat avec sa date limite, sauf s’il est épuisé', () => {
  const card = (left: number) => mount(UiDishCard, { props: { name: 'Atassi', price: 1500, left, note: 'Commandez avant jeudi 18 h', href: '/vente/x' } })
  expect(card(40).attributes('href')).toBe('/vente/x')
  expect(card(40).text()).toContain('Commandez avant jeudi 18 h')
  expect(card(40).text()).not.toContain('reste')
  expect(card(3).text()).toContain('Il en reste 3')
  expect(card(0).text()).toContain('Épuisé')
  expect(card(0).text()).not.toContain('Commandez avant')
})

it('choisit un jour de livraison', async () => {
  const days = ['2027-01-09', '2027-01-10'].map((value) => ({ value, name: 'sam.', date: '9 janv.' }))
  const picker = mount(UiDayPicker, { props: { label: 'Jour', days, modelValue: '2027-01-09' } })
  expect(picker.findAll('button').map((button) => button.attributes('aria-pressed'))).toEqual(['true', 'false'])
  await picker.findAll('button')[1]!.trigger('click')
  expect(picker.emitted('update:modelValue')).toEqual([['2027-01-10']])
})

it('reste en clair même sur un téléphone en sombre, sauf choix de la personne', () => {
  vi.stubGlobal('matchMedia', () => ({ matches: true }))
  localStorage.clear(); new Function(themeScript)()
  expect(currentTheme()).toBe('light')
  setTheme('dark'); document.documentElement.dataset.theme = ''; new Function(themeScript)()
  expect(currentTheme()).toBe('dark')
  localStorage.clear(); vi.unstubAllGlobals()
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

it('ne laisse entrer aucune lettre dans un numéro, et dit pourquoi', async () => {
  const phone = mount(UiPhoneInput, { props: { label: 'Téléphone' } })
  const field = phone.get('input')
  await field.setValue('01 97ab'); await flushPromises()
  expect(field.element.value).toBe('01 97')
  expect(phone.text()).toContain('Des chiffres seulement.')
  await field.setValue('97000000'); await field.trigger('blur')
  expect(phone.text()).toContain('Ajoutez 01 devant : 01 97 00 00 00')
  await field.setValue('+229 01 97 00 00 00 99'); await flushPromises()
  expect(field.element.value).toBe('01 97 00 00 00')
  expect(phone.emitted('update:modelValue')?.at(-1)).toEqual(['+2290197000000'])
})

it('garde le curseur à sa place quand on corrige un chiffre au milieu', async () => {
  const phone = mount(UiPhoneInput, { props: { label: 'Téléphone', modelValue: '+2290197000000' }, attachTo: document.body })
  const field = phone.get('input').element
  field.value = '01 957 00 00 00'; field.setSelectionRange(5, 5)
  await phone.get('input').trigger('input'); await flushPromises()
  expect([field.value, field.selectionStart]).toEqual(['01 95 70 00 00', 5])
  phone.unmount()
})

it('refuse les lettres dans une distance et dans une quantité', async () => {
  const km = mount(UiInput, { props: { label: 'Distance', only: 'decimal' } })
  await km.get('input').setValue('2.5km,3')
  expect(km.emitted('update:modelValue')?.at(-1)).toEqual(['2,53'])
  const count = mount(UiCounter, { props: { label: 'Quantité', modelValue: 1 } })
  const field = count.get('input')
  field.element.value = '1a2'; await field.trigger('input')
  expect(field.element.value).toBe('12')
})
