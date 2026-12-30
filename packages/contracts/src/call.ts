/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:24
 * @ Description: Le seul endroit qui appelle l'API : identifiants de l'appel, nouvel essai sans double action, erreurs lisibles (décision 19).
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */

const DEVICE_KEY = 'device_id'
const RETRY_AFTER_MS = [600, 2000]

let baseUrl = ''
let fixedDeviceId: string | null = null
/** En-têtes ajoutés à chaque appel ; sert au serveur du site à dire pour qui il appelle. */
let extraHeaders: () => Record<string, string> = () => ({})
/** Clés des actions sans réponse : le même contenu renvoyé garde la même clé. */
const waitingKeys = new Map<string, string>()

/** Erreur rendue par l'API, avec une phrase affichable telle quelle. */
export class ApiError extends Error {
  constructor(readonly status: number, readonly code: string, message: string, readonly fields: Record<string, string> = {}, readonly requestId: string | null = null) {
    super(message)
    this.name = 'ApiError'
  }
}

/** Donne l'adresse de l'API, et l'appareil du serveur quand la page est rendue par lui. */
export function configureApi(options: { baseUrl: string; deviceId?: string; headers?: () => Record<string, string> }): void {
  baseUrl = options.baseUrl.replace(/\/$/, '')
  fixedDeviceId = options.deviceId ?? null
  extraHeaders = options.headers ?? (() => ({}))
}

/** Phrase à montrer pour n'importe quelle erreur. */
export function errorMessage(error: unknown): string {
  return error instanceof ApiError ? error.message : 'Une erreur est survenue. Réessayez.'
}

/** Phrase d'un champ précis, s'il est en cause. */
export function fieldError(error: unknown, field: string): string | null {
  return error instanceof ApiError ? (error.fields[field] ?? null) : null
}

/** Identifiant unique ; marche aussi sur un vieux téléphone ou sans HTTPS. */
export function uuid(): string {
  if (typeof crypto.randomUUID === 'function') return crypto.randomUUID()
  const bytes = crypto.getRandomValues(new Uint8Array(16))
  bytes[6] = (bytes[6]! & 0x0f) | 0x40
  bytes[8] = (bytes[8]! & 0x3f) | 0x80
  const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('')
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`
}

/** Identifiant de cet appareil, créé à la première visite puis gardé. */
export function deviceId(): string {
  if (fixedDeviceId) return fixedDeviceId
  try {
    const known = localStorage.getItem(DEVICE_KEY)
    if (known) return known
    const created = uuid()
    localStorage.setItem(DEVICE_KEY, created)
    return created
  } catch {
    // Stockage refusé : un identifiant pour cette visite
    return (fixedDeviceId = uuid())
  }
}

/** Résume le contenu envoyé, pour reconnaître la même action. */
function describe(method: string, url: string, body: unknown): string {
  if (body instanceof FormData) {
    return [method, url, ...[...body.entries()].map(([name, value]) => (value instanceof File ? `${name}:${value.name}:${value.size}` : `${name}:${value}`))].join('|')
  }
  return [method, url, String(body ?? '')].join('|')
}

/** Lit la réponse ; une réponse en erreur devient une ApiError. */
async function read<T>(response: Response): Promise<T> {
  const body = await response.json().catch(() => null)
  if (response.ok) return body as T
  const error = body?.error
  throw new ApiError(response.status, error?.code ?? 'server_error', error?.message ?? 'Une erreur est survenue chez nous. Réessayez.', error?.fields ?? {}, error?.request_id ?? null)
}

/**
 * Appelle l'API. Une coupure de réseau est réessayée deux fois, avec la même clé d'action :
 * l'API n'agit qu'une fois, même si le premier envoi était arrivé.
 */
export async function call<T>(url: string, options: RequestInit = {}): Promise<T> {
  const method = (options.method ?? 'GET').toUpperCase()
  const changes = method !== 'GET'
  const action = changes ? describe(method, url, options.body) : ''
  const key = changes ? (waitingKeys.get(action) ?? uuid()) : null
  if (key) waitingKeys.set(action, key)

  for (let attempt = 0; ; attempt++) {
    const headers = new Headers(options.headers)
    headers.set('Accept', 'application/json')
    headers.set('X-Device-Id', deviceId())
    headers.set('X-Request-Id', uuid())
    if (key) headers.set('Idempotency-Key', key)
    for (const [name, value] of Object.entries(extraHeaders())) headers.set(name, value)
    // Un formulaire avec fichiers écrit lui-même son type
    if (options.body instanceof FormData) headers.delete('Content-Type')
    let response: Response
    try {
      response = await fetch(`${baseUrl}/v1${url}`, { ...options, headers, credentials: 'include' })
    } catch (error) {
      if (options.signal?.aborted) throw error
      const wait = RETRY_AFTER_MS[attempt]
      if (wait === undefined) throw new ApiError(0, 'offline', 'Pas de réseau. Vérifiez votre connexion et réessayez.')
      await new Promise((resolve) => setTimeout(resolve, wait))
      continue
    }
    // L'API a répondu : la prochaine action aura une nouvelle clé. Une panne garde la sienne.
    if (response.status < 500) waitingKeys.delete(action)
    return read<T>(response)
  }
}
