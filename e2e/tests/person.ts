/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:44
 * @ Description: Outils des parcours du site : ouvrir une session avec le code reçu dans la boîte d'essai.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 23:28
 */

import { randomUUID } from 'node:crypto'
import type { APIRequestContext, APIResponse } from '@playwright/test'

export const API = process.env.API_URL ?? 'http://localhost:57080'
const MAIL = process.env.MAIL_URL ?? 'http://localhost:57025'

/** Appel à l'API avec nos identifiants. */
export function send(request: APIRequestContext, method: string, path: string, options: Record<string, unknown> = {}, device = randomUUID()): Promise<APIResponse> {
  return request.fetch(`${API}/v1${path}`, { method, ...options, headers: { Accept: 'application/json', 'X-Device-Id': device, 'X-Request-Id': randomUUID(), 'Idempotency-Key': randomUUID() } })
}

/** Dernier message de ce contact qui contient ce qu'on cherche, avec un essai toutes les 300 ms. */
export async function lastMessage(request: APIRequestContext, contact: string, wanted = /./, since = 0): Promise<string> {
  const key = contact.replace(/^0/, '').replace(/\s/g, '')
  for (let i = 0; i < 40; i++) {
    const { messages } = await (await request.get(`${MAIL}/api/v1/messages?limit=100`)).json() as { messages: { To: { Address: string }[]; Snippet: string; Created: string }[] }
    const found = messages.find((message) => message.To[0]!.Address.includes(key) && wanted.test(message.Snippet) && Date.parse(message.Created) >= since)
    if (found) return found.Snippet
    await new Promise((resolve) => setTimeout(resolve, 300))
  }
  throw new Error(`Aucun message pour ${contact}`)
}

/** Code de connexion envoyé depuis ce moment. */
export async function loginCode(request: APIRequestContext, contact: string, since = 0): Promise<string> {
  return (await lastMessage(request, contact, /\b\d{6}\b/, since)).match(/\b\d{6}\b/)![0]
}

/** Numéro béninois inventé, différent à chaque test. */
export function newPhone(): string {
  return `0197${String(Math.floor(Math.random() * 1e6)).padStart(6, '0')}`
}

/** Connecte une personne ; la session reste dans « request ». */
export async function signIn(request: APIRequestContext, phone = newPhone()): Promise<string> {
  const since = Date.now() - 1000
  await send(request, 'POST', '/login-codes', { data: { contact: phone } })
  const code = await loginCode(request, phone, since)
  const answer = await send(request, 'POST', '/sessions', { data: { contact: phone, code } })
  if (!answer.ok()) throw new Error(await answer.text())
  return phone
}
