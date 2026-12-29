/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Garde une saisie en cours sur le téléphone : une coupure ou un appel ne fait rien perdre.
 */

/** Rend l'objet à remplir, et de quoi effacer le brouillon une fois envoyé. */
export function useDraft<T extends object>(key: string, initial: T): { form: T; clear: () => void } {
  const name = `brouillon:${key}`
  let saved: Partial<T> = {}
  try {
    saved = JSON.parse(localStorage.getItem(name) ?? '{}') as Partial<T>
  } catch {
    // Brouillon illisible ou mémoire interdite : on part de zéro
  }
  const form = reactive({ ...initial, ...saved }) as T
  const stop = watch(form, (value) => {
    try {
      localStorage.setItem(name, JSON.stringify(value))
    } catch {
      // Mémoire pleine : la saisie continue, sans brouillon
    }
  }, { deep: true })

  return {
    form,
    clear: () => {
      stop()
      localStorage.removeItem(name)
    },
  }
}
