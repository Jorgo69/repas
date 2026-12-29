/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:25
 * @ Description: Lance une action et garde son erreur, pour l'afficher à côté du bon champ.
 */

import { computed, ref, type ComputedRef, type Ref } from 'vue'
import { errorMessage, fieldError } from './call.ts'

export interface Action<Args extends unknown[]> {
  /** Lance l'action ; rend vrai si elle a réussi */
  run: (...args: Args) => Promise<boolean>
  pending: Ref<boolean>
  error: Ref<unknown>
  /** Phrase générale, vide si tout va bien */
  message: ComputedRef<string | null>
  /** Phrase d'un champ */
  field: (name: string) => string | null
}

/** Entoure une fonction d'appel. Une seule exécution à la fois. */
export function useAction<Args extends unknown[]>(work: (...args: Args) => Promise<unknown>): Action<Args> {
  const pending = ref(false)
  const error = ref<unknown>(null)

  /** Exécute, retient l'erreur, et ne la lance pas : l'écran la montre. */
  async function run(...args: Args): Promise<boolean> {
    if (pending.value) return false
    pending.value = true
    error.value = null
    try {
      await work(...args)
      return true
    } catch (problem) {
      error.value = problem
      return false
    } finally {
      pending.value = false
    }
  }

  return { run, pending, error, message: computed(() => (error.value ? errorMessage(error.value) : null)), field: (name) => fieldError(error.value, name) }
}
