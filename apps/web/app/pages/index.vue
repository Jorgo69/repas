<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:06
  @ Description: « Cette semaine » : tous les plats à commander, rangés par jour, avec une recherche.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:52
-->
<script setup lang="ts">
import { search, useConfig } from '@repas/contracts'
import { UiButton, UiDishRow, UiEmpty, UiInput, UiNotice, UiSelect } from '@repas/ui'
import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import { LocateFixed, Search, UtensilsCrossed } from '@lucide/vue'

const { public: { appName } } = useRuntimeConfig()
useSeoMeta({ title: `${appName} : les plats de la semaine`, description: 'Commandez des plats faits maison, livrés près de chez vous au Bénin.' })
const route = useRoute()
const router = useRouter()
const typed = ref(String(route.query.q ?? ''))
const near = ref<{ latitude: number; longitude: number } | null>(null)
const { data: config, suspense: loadConfig } = useConfig()
const ALL = 'toutes'
const city = computed({ get: () => String(route.query.ville ?? ALL), set: (value: string) => { void change({ ville: value === ALL ? undefined : value }) } })
const cities = computed(() => [{ value: ALL, label: 'Toutes' }, ...(config.value?.cities ?? []).map((one) => ({ value: one.id, label: one.name }))])
// La position reste hors de l'adresse de la page
const wanted = computed(() => ({ q: String(route.query.q ?? '') || null, city_id: city.value === ALL ? null : city.value, ...near.value }))
const { data, isPending, error, refetch, suspense } = useQuery({ queryKey: ['recherche', wanted], queryFn: () => search(wanted.value), placeholderData: keepPreviousData })
onServerPrefetch(() => Promise.all([suspense(), loadConfig()]))

/** Garde la recherche dans l'adresse : on peut la partager et revenir en arrière. */
function change(query: Record<string, string | undefined>): Promise<unknown> {
  return router.replace({ query: { ...route.query, ...query } })
}
/** Trie par distance. Un refus laisse le tri habituel. */
function locate(): void {
  navigator.geolocation.getCurrentPosition(({ coords }) => { near.value = { latitude: coords.latitude, longitude: coords.longitude } }, () => undefined, { timeout: 15_000 })
}
/** « Chez Afi, à 2 km ». */
function details(dish: { shop_name: string; city: string; distance_m: number | null }): string {
  return dish.distance_m === null ? `${dish.shop_name}, ${dish.city}` : `${dish.shop_name}, à ${(dish.distance_m / 1000).toLocaleString('fr-FR')} km`
}
</script>

<template>
  <h1 class="text-title font-bold">Cette semaine</h1>
  <form role="search" class="grid gap-3" @submit.prevent="change({ q: typed.trim() || undefined })">
    <UiInput v-model="typed" label="Quel plat ?" type="search" placeholder="Atassi, poulet braisé…"><template #after><UiButton type="submit" variant="quiet" icon label="Chercher"><Search :size="22" aria-hidden="true" /></UiButton></template></UiInput>
    <div class="grid grid-cols-[1fr_auto] items-end gap-3"><UiSelect v-model="city" label="Ville" :options="cities" /><UiButton variant="secondary" :disabled="Boolean(near)" @click="locate"><LocateFixed :size="20" aria-hidden="true" />Près de moi</UiButton></div>
  </form>
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!data?.days.length" title="Aucune vente ouverte" text="Les vendeuses ouvrent souvent leurs ventes le lundi." :icon="UtensilsCrossed" />
    <template v-else>
      <UiNotice v-if="!data.exact">Rien pour cette recherche. Voici ce qui se commande cette semaine.</UiNotice>
      <section v-for="day in data.days" :key="day.date" class="grid gap-3">
        <h2 class="text-sub font-bold first-letter:uppercase">{{ sayDay(day.date) }}</h2>
        <UiDishRow v-for="dish in day.dishes" :key="dish.sale_dish_id" :name="dish.name" :price="dish.price" :photo="dish.photo" :left="dish.left" :details="details(dish)" :href="`/vente/${dish.sale_slug}`" />
      </section>
    </template>
  </QueryState>
  <UiButton href="/vendre" variant="quiet">Je vends des plats</UiButton>
</template>
