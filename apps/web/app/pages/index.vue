<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:06
  @ Description: « Cette semaine » : les plats à commander, un jour de livraison à la fois, avec une recherche.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 07:57
-->
<script setup lang="ts">
import { search, useConfig } from '@repas/contracts'
import { UiButton, UiChoice, UiDayPicker, UiDialog, UiDishCard, UiEmpty, UiInput, UiNotice } from '@repas/ui'
import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import { LocateFixed, Search, SlidersHorizontal, UtensilsCrossed } from '@lucide/vue'

definePageMeta({ wide: true })
const { public: { appName } } = useRuntimeConfig()
useSeoMeta({ title: `${appName} : les plats de la semaine`, description: 'Commandez des plats faits maison, livrés près de chez vous au Bénin.' })
const route = useRoute()
const router = useRouter()
const typed = ref(String(route.query.q ?? ''))
const filtering = ref(false)
const refused = ref(false)
const near = ref<{ latitude: number; longitude: number } | null>(null)
const { data: config, suspense: loadConfig } = useConfig()
const ALL = 'toutes'
const city = computed({ get: () => String(route.query.ville ?? ALL), set: (value: string) => { void change({ ville: value === ALL ? undefined : value }) } })
const cities = computed(() => [{ value: ALL, label: 'Toutes les villes' }, ...(config.value?.cities ?? []).map((one) => ({ value: one.id, label: one.name }))])
// La position reste hors de l'adresse de la page
const wanted = computed(() => ({ q: String(route.query.q ?? '') || null, city_id: city.value === ALL ? null : city.value, ...near.value }))
const { data, isPending, error, refetch, suspense } = useQuery({ queryKey: ['recherche', wanted], queryFn: () => search(wanted.value), placeholderData: keepPreviousData })
onServerPrefetch(() => Promise.all([suspense(), loadConfig()]))

// Un seul jour à l'écran : celui de l'adresse s'il existe encore, sinon le plus proche
const days = computed(() => data.value?.days ?? [])
const day = computed({ get: () => (days.value.find((one) => one.date === route.query.jour) ?? days.value[0])?.date, set: (value) => { void change({ jour: value }) } })
const dishes = computed(() => days.value.find((one) => one.date === day.value)?.dishes ?? [])
// Peu de plats d'abord : une liste courte se lit, une liste sans fin décourage
const STEP = 8
const shown = ref(STEP)
watch([day, wanted], () => { shown.value = STEP })
const filters = computed(() => Number(city.value !== ALL) + Number(near.value !== null))

/** Garde la recherche dans l'adresse : on peut la partager et revenir en arrière. */
function change(query: Record<string, string | undefined>): Promise<unknown> {
  return router.replace({ query: { ...route.query, ...query } })
}
/** Trie par distance, ou arrête de le faire. Un refus laisse le tri habituel, et le dit. */
function locate(): void {
  refused.value = false
  if (near.value) { near.value = null; return }
  navigator.geolocation.getCurrentPosition(({ coords }) => { near.value = { latitude: coords.latitude, longitude: coords.longitude } }, () => { refused.value = true }, { timeout: 15_000 })
}
/** « Chez Afi, à 2 km ». */
function details(dish: { shop_name: string; city: string; distance_m: number | null }): string {
  return dish.distance_m === null ? `${dish.shop_name}, ${dish.city}` : `${dish.shop_name}, à ${(dish.distance_m / 1000).toLocaleString('fr-FR')} km`
}
</script>

<template>
  <header class="grid gap-1">
    <h1 class="text-title font-bold">Des plats faits maison, le jour de votre choix</h1>
    <p class="text-soft">Commandez maintenant. La vendeuse cuisine pour vous, et vous recevez votre plat ce jour-là.</p>
  </header>
  <form role="search" class="grid grid-cols-[1fr_auto] items-end gap-2" @submit.prevent="change({ q: typed.trim() || undefined })">
    <UiInput v-model="typed" label="Quel plat ?" type="search" placeholder="Atassi, aloko…"><template #after><UiButton type="submit" variant="quiet" icon label="Chercher"><Search :size="22" aria-hidden="true" /></UiButton></template></UiInput>
    <UiDialog v-model:open="filtering" title="Filtrer les plats" sheet>
      <template #trigger><UiButton variant="secondary"><SlidersHorizontal :size="20" aria-hidden="true" />Filtrer<template v-if="filters"> ({{ filters }})</template></UiButton></template>
      <div role="radiogroup" aria-label="Ville"><UiChoice v-for="one in cities" :key="one.value" type="radio" name="ville" :value="one.value" :label="one.label" :model-value="city" @update:model-value="city = one.value" /></div>
      <UiButton variant="secondary" @click="locate"><LocateFixed :size="20" aria-hidden="true" />{{ near ? 'Ne plus trier par distance' : 'Près de moi' }}</UiButton>
      <UiNotice v-if="refused">Position introuvable. Choisissez plutôt une ville.</UiNotice>
      <UiButton block @click="filtering = false">Voir les plats</UiButton>
    </UiDialog>
  </form>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!days.length" title="Aucune vente ouverte" text="Les vendeuses ouvrent souvent leurs ventes le lundi." :icon="UtensilsCrossed" />
    <template v-else>
      <UiNotice v-if="!data?.exact">Rien pour cette recherche. Voici ce qui se commande en ce moment.</UiNotice>
      <section class="grid grid-cols-[minmax(0,1fr)] gap-3">
        <h2 class="text-sub font-bold">Quel jour voulez-vous manger ?</h2>
        <UiDayPicker v-model="day" label="Jour de livraison" :days="days.map((one) => dayChoice(one.date))" />
        <ul class="grid gap-4 min-[480px]:grid-cols-2 lg:grid-cols-4">
          <li v-for="(dish, i) in dishes.slice(0, shown)" :key="dish.sale_dish_id">
            <UiDishCard :name="dish.name" :price="dish.price" :photo="dish.photo" :left="dish.left" :details="details(dish)" :note="`Commandez avant ${sayMoment(dish.closes_at)}`" :href="`/vente/${dish.sale_slug}`" sizes="(min-width: 1024px) 260px, (min-width: 480px) 50vw, 100vw" :eager="i === 0" />
          </li>
        </ul>
        <UiButton v-if="dishes.length > shown" variant="secondary" @click="shown += STEP">Voir plus de plats</UiButton>
      </section>
    </template>
  </QueryState>
  <UiButton href="/vendre" variant="quiet">Je vends des plats</UiButton>
</template>
