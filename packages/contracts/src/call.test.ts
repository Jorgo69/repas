/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:24
 * @ Description: Appel commun : identifiants, nouvel essai avec la même clé, erreurs lisibles.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */

import { beforeEach, expect, it, vi } from 'vitest'
import { ApiError, call, configureApi, errorMessage, fieldError, uuid } from './call.ts'

const answer = (status: number, body: unknown) => new Response(JSON.stringify(body), { status })
const header = (index: number, name: string) => (vi.mocked(fetch).mock.calls[index]![1]!.headers as Headers).get(name)
const isUuid = /^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/

beforeEach(() => {
  configureApi({ baseUrl: 'http://api.test/' })
  vi.useFakeTimers()
})

it('envoie les identifiants, et la clé seulement pour une action', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => answer(200, { ok: true })))
  await call('/me')
  await call('/me', { method: 'PATCH', body: '{}' })
  expect(vi.mocked(fetch).mock.calls[0]![0]).toBe('http://api.test/v1/me')
  expect(header(0, 'X-Device-Id')).toMatch(isUuid)
  expect(header(0, 'X-Device-Id')).toBe(header(1, 'X-Device-Id'))
  expect(header(0, 'X-Request-Id')).not.toBe(header(1, 'X-Request-Id'))
  expect(header(0, 'Idempotency-Key')).toBeNull()
  expect(header(1, 'Idempotency-Key')).toMatch(isUuid)
})

it('ajoute les en-têtes du serveur du site, relus à chaque appel', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => answer(200, {})))
  let address = '41.85.0.1'
  configureApi({ baseUrl: 'http://api.test', headers: () => ({ 'X-Forwarded-For': address }) })
  await call('/me')
  address = '41.85.0.2'
  await call('/me')
  expect([header(0, 'X-Forwarded-For'), header(1, 'X-Forwarded-For')]).toEqual(['41.85.0.1', '41.85.0.2'])
})

it('réessaie avec la même clé après une coupure, même si la personne rappuie', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => { throw new TypeError('réseau') }))
  const pay = () => call('/orders', { method: 'POST', body: '{"a":1}' })
  const first = expect(pay()).rejects.toMatchObject({ code: 'offline' })
  await vi.runAllTimersAsync(); await first
  vi.mocked(fetch).mockImplementation(async () => answer(201, {}))
  await pay()
  const keys = new Set([0, 1, 2, 3].map((i) => header(i, 'Idempotency-Key')))
  expect(keys.size).toBe(1)
  // L'action a abouti : la suivante, identique, est une nouvelle action
  await pay()
  expect(header(4, 'Idempotency-Key')).not.toBe(header(3, 'Idempotency-Key'))
})

it('rend une phrase et le champ en cause', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => answer(422, { error: { code: 'invalid_fields', message: 'Vérifiez.', fields: { name: 'Trop court.' }, request_id: 'r1' } })))
  const error = await call('/me').catch((e: unknown) => e)
  expect(error).toBeInstanceOf(ApiError)
  expect(errorMessage(error)).toBe('Vérifiez.')
  expect(fieldError(error, 'name')).toBe('Trop court.')
  expect(fieldError(error, 'phone')).toBeNull()
})

it('garde une phrase claire quand la réponse n’est pas lisible', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => new Response('<html>', { status: 502 })))
  await expect(call('/me')).rejects.toMatchObject({ status: 502, message: 'Une erreur est survenue chez nous. Réessayez.' })
})

it('crée un identifiant sur un vieux téléphone', () => {
  vi.stubGlobal('crypto', { getRandomValues: (bytes: Uint8Array) => bytes.fill(7) })
  expect(uuid()).toMatch(isUuid)
  vi.unstubAllGlobals()
})
