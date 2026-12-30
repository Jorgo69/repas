/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 14:51
 * @ Description: Dit ce qui manque dans un formulaire dès qu'on passe à côté, sans attendre l'envoi.
 */

import { computed, nextTick, ref, type Ref } from 'vue'

/** Une chose demandée. `key` est le nom du champ dans l'API et le `data-champ` de l'écran. */
export interface Need { key: string; name: string; text: string; ok: boolean }

/** Un email plausible ; l'API garde le dernier mot. */
export function isEmail(text: string): boolean {
  return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(text.trim())
}

/**
 * Suit les choses demandées, dans l'ordre de l'écran.
 * Une erreur se montre quand on quitte un champ, quand on le saute, ou quand on veut envoyer.
 */
export function useNeeds(needs: Ref<Need[]>) {
  const seen = ref<string[]>([])
  const tried = ref(false)
  const missing = computed(() => needs.value.filter((one) => !one.ok))

  /** Le message d'un champ, ou rien s'il est bon ou pas encore vu. */
  function error(key: string): string | null {
    const need = missing.value.find((one) => one.key === key)
    return need && (tried.value || seen.value.includes(key)) ? need.text : null
  }
  /** Résumé à garder près du bouton, une fois qu'on a voulu envoyer. */
  const summary = computed(() => (tried.value && missing.value.length ? `Il manque : ${missing.value.map((one) => one.name).join(', ')}.` : null))

  /** Retient des champs vus. Un court délai : un message qui apparaît pendant un clic ferait bouger le bouton visé. */
  function see(keys: string[]): void {
    setTimeout(() => { seen.value = [...new Set([...seen.value, ...keys])] }, 250)
  }
  /** Le champ demandé où se trouve un élément. */
  const keyOf = (target: EventTarget | null) => (target instanceof Element ? target.closest<HTMLElement>('[data-champ]')?.dataset.champ : undefined)

  /** On entre dans un champ : ceux d'avant ont été sautés. */
  function enter(event: FocusEvent): void {
    const at = needs.value.findIndex((one) => one.key === keyOf(event.target))
    if (at > 0) see(needs.value.slice(0, at).map((one) => one.key))
  }
  /** On quitte un champ pour de bon. */
  function leave(event: FocusEvent): void {
    const key = keyOf(event.target)
    if (key && key !== keyOf(event.relatedTarget)) see([key])
  }

  /** Vrai si tout est rempli. Sinon, montre tout ce qui manque et va au premier. */
  async function check(): Promise<boolean> {
    const first = missing.value[0]
    if (!first) return true
    tried.value = true
    await nextTick()
    const part = document.querySelector<HTMLElement>(`[data-champ="${first.key}"]`)
    const field = part?.matches('input, textarea') ? part : (part?.querySelector<HTMLElement>('[aria-invalid="true"]') ?? part?.querySelector<HTMLElement>('input, textarea, button:not(:disabled)'))
    field?.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })
    field?.focus({ preventScroll: true })
    return false
  }
  /** Repart d'un formulaire vierge. */
  function reset(): void {
    seen.value = []
    tried.value = false
  }
  return { error, summary, enter, leave, check, reset }
}
