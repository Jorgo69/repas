/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 08:40
 * @ Description: Ville choisie dans l'en-tête, retenue d'une visite à l'autre. Un lien partagé peut en imposer une autre.
 */
import { useConfig } from '@repas/contracts'

/** Ville du moment, liste des villes et de quoi en changer. */
export function useCity() {
  const route = useRoute()
  const { data: config, isPending, suspense } = useConfig()
  // Un cookie, pas la mémoire du téléphone : le serveur prépare l'accueil avec la bonne ville
  const kept = useCookie<string | null>('ville', { maxAge: 31_536_000, sameSite: 'lax', default: () => null })
  const cities = computed(() => config.value?.cities ?? [])
  // Une ville retirée depuis ne doit pas vider l'accueil
  const city = computed(() => cities.value.find((one) => one.id === ((route.path === '/' && route.query.ville) || kept.value)) ?? null)

  /** Retient la ville ; sur l'accueil, l'adresse suit. */
  function choose(id: string | null): void {
    kept.value = id
    if (route.path === '/') void navigateTo({ query: { ...route.query, ville: id ?? undefined } }, { replace: true })
  }

  return { city, cities, choose, isPending, suspense }
}
