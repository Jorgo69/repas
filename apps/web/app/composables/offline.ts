/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:22
 * @ Description: Travailler sans réseau : garder la dernière lecture, faire attendre les actions, ouvrir la page.
 */

import { ApiError } from '@repas/contracts'

/** Lit une valeur gardée dans le téléphone. */
export function readKept<T>(name: string): T | undefined {
  try {
    return JSON.parse(localStorage.getItem(`garde:${name}`) ?? 'null') ?? undefined
  } catch {
    // Mémoire illisible : comme si rien n'était gardé
    return undefined
  }
}

/** Garde une valeur, ou l'efface si elle est vide. */
export function keep(name: string, value: unknown): void {
  try {
    if (value == null) localStorage.removeItem(`garde:${name}`)
    else localStorage.setItem(`garde:${name}`, JSON.stringify(value))
  } catch {
    // Mémoire pleine : la page marche, sans copie
  }
}

/** Efface tout ce qui a été gardé : à la déconnexion, aucun client ne reste dans le téléphone. */
export function forgetKept(): void {
  for (const name of Object.keys(localStorage)) if (name.startsWith('garde:')) localStorage.removeItem(name)
}

/** La page s'ouvre même sans réseau, une fois vue avec. */
export function useOfflinePage(): void {
  onMounted(async () => {
    if (!('serviceWorker' in navigator)) return
    await navigator.serviceWorker.register('/sw.js').catch(() => undefined)
    const ready = await navigator.serviceWorker.ready
    // Les fichiers déjà chargés avant lui
    const files = performance.getEntriesByType('resource').map((entry) => entry.name).filter((url) => url.startsWith(`${location.origin}/_nuxt/`))
    ready.active?.postMessage([location.pathname, ...files])
  })
}

/** Réseau du téléphone. */
export function useNetwork(): Ref<boolean> {
  const online = ref(true)
  const read = (): void => { online.value = navigator.onLine }
  onMounted(() => { read(); addEventListener('online', read); addEventListener('offline', read) })
  onUnmounted(() => { removeEventListener('online', read); removeEventListener('offline', read) })
  return online
}

/**
 * Actions qui attendent le réseau, dans l'ordre. Elles survivent à une page fermée.
 * L'API accepte la même action deux fois : un envoi coupé se refait sans risque.
 */
export function useWaiting<T>(name: string, send: (action: T) => Promise<unknown>, refused: (action: T, error: ApiError) => void) {
  const waiting = ref(readKept<T[]>(name) ?? []) as Ref<T[]>
  /** Le dernier envoi n'est pas passé : le téléphone peut se croire connecté sans l'être */
  const cut = ref(false)
  let running = false
  let timer: ReturnType<typeof setInterval> | undefined

  /** Envoie tout ce qui attend, et s'arrête à la première coupure. */
  async function flush(): Promise<void> {
    if (running) return
    running = true
    while (waiting.value.length) {
      const action = waiting.value[0]!
      try {
        await send(action)
      } catch (error) {
        const known = error instanceof ApiError ? error : null
        // Réseau ou panne : on garde. Un refus, lui, ne changera pas : on le dit.
        if (!known || known.status === 0 || known.status >= 500) {
          cut.value = true
          break
        }
        refused(action, known)
      }
      cut.value = false
      waiting.value = waiting.value.slice(1)
      keep(name, waiting.value)
    }
    running = false
  }

  onMounted(() => { void flush(); addEventListener('online', flush); timer = setInterval(flush, 15_000) })
  onUnmounted(() => { removeEventListener('online', flush); clearInterval(timer) })

  return {
    waiting,
    cut,
    add: async (action: T) => {
      waiting.value = [...waiting.value, action]
      keep(name, waiting.value)
      await flush()
    },
  }
}
