/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Attend la fin de la frappe avant de chercher.
 */

import type { Ref } from 'vue'

/** Suit une valeur avec un petit retard. */
export function refDebounced<T>(source: Ref<T>, delay: number): Readonly<Ref<T>> {
  const late = ref(source.value) as Ref<T>
  let timer: ReturnType<typeof setTimeout> | undefined
  watch(source, (value) => {
    clearTimeout(timer)
    timer = setTimeout(() => { late.value = value }, delay)
  })
  onUnmounted(() => clearTimeout(timer))
  return late
}
