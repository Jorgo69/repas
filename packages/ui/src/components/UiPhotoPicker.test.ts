/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:48
 * @ Description: Choix de photo : le formulaire sait qu'un envoi est en cours, et une photo refusée ne reste pas.
 */

import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, expect, it, vi } from 'vitest'
import UiPhotoPicker, { type SentPhoto } from './UiPhotoPicker.vue'

vi.mock('../shrink.ts', () => ({ shrinkPhoto: (file: File) => Promise.resolve(file) }))
beforeEach(() => {
  URL.createObjectURL = () => 'blob:photo'
  URL.revokeObjectURL = () => undefined
})

const photo = (state: SentPhoto['state'], reason: string | null = null): SentPhoto => ({ id: 'p1', state, reason, preview: null })

/** Monte le composant et choisit un fichier. */
async function pick(send: () => Promise<SentPhoto>, follow?: () => Promise<SentPhoto>) {
  const view = mount(UiPhotoPicker, { props: { label: 'Votre photo', send, follow } })
  const input = view.get('input')
  Object.defineProperty(input.element, 'files', { value: [new File(['x'], 'a.jpg', { type: 'image/jpeg' })] })
  Object.defineProperty(input.element, 'value', { value: '', writable: true })
  await input.trigger('change')
  return view
}

it('annonce l’envoi en cours, puis donne la photo', async () => {
  let finish: (sent: SentPhoto) => void = () => undefined
  const view = await pick(() => new Promise((resolve) => { finish = resolve }))
  await flushPromises()
  expect(view.emitted('update:sending')).toEqual([[true]])
  expect(view.emitted('update:modelValue')).toBeUndefined()
  finish(photo('published'))
  await flushPromises()
  expect(view.emitted('update:sending')).toEqual([[true], [false]])
  expect(view.emitted('update:modelValue')).toEqual([['p1']])
})

it('libère le formulaire quand l’envoi échoue, et le dit', async () => {
  const view = await pick(() => Promise.reject(new Error('Pas de réseau')))
  await flushPromises()
  expect(view.emitted('update:sending')?.at(-1)).toEqual([false])
  expect(view.get('[role=status]').text()).toBe('Pas de réseau')
})

it('retire une photo refusée au contrôle', async () => {
  vi.useFakeTimers()
  const view = await pick(() => Promise.resolve(photo('checking')), () => Promise.resolve(photo('refused', 'Un numéro est écrit dessus.')))
  await vi.advanceTimersByTimeAsync(2000)
  expect(view.emitted('update:modelValue')).toEqual([['p1'], [null]])
  expect(view.get('[role=status]').text()).toBe('Un numéro est écrit dessus.')
  vi.useRealTimers()
})
