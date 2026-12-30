<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:06
  @ Description: « Cette semaine » : les plats à commander, un jour de livraison à la fois, avec une recherche.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 10:25
-->
<script setup lang="ts">
import { search, useShowcase } from '@repas/contracts'
import { UiButton, UiDayPicker, UiDishCard, UiEmpty, UiNotice } from '@repas/ui'
import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import { LocateFixed, Star, Timer, UtensilsCrossed, X } from '@lucide/vue'

definePageMeta({ wide: true })
const { public: { appName } } = useRuntimeConfig()
useSeoMeta({ title: `${appName} : les plats de la semaine`, description: 'Commandez des plats faits maison, livrés près de chez vous au Bénin.' })
const route = useRoute()
const router = useRouter()
const refused = ref(false)
const near = ref<{ latitude: number; longitude: number } | null>(null)
const { city, isPending: citiesPending, suspense: loadCities } = useCity()
const text = computed(() => String(route.query.q ?? ''))
// Dans l'adresse : une catégorie se partage et le bouton « retour » marche
const category = computed({ get: () => (route.query.categorie ? String(route.query.categorie) : undefined), set: (value) => { void change({ categorie: value }) } })
// La position reste hors de l'adresse de la page
const wanted = computed(() => ({ q: text.value || null, city_id: city.value?.id ?? null, category_id: text.value ? null : category.value ?? null, ...near.value }))
const { data, isPending, error, refetch, suspense } = useQuery({ queryKey: ['recherche', wanted], queryFn: () => search(wanted.value), placeholderData: keepPreviousData, enabled: () => !citiesPending.value })
// La vitrine ne bloque jamais les plats : si elle manque, la page vit sans elle
const { data: showcase, suspense: loadShowcase } = useShowcase(computed(() => (city.value ? { city_id: city.value.id } : {})), { query: { placeholderData: keepPreviousData, enabled: () => !citiesPending.value } })
// La ville d'abord : elle décide de ce qu'on cherche
onServerPrefetch(async () => { await loadCities(); await Promise.all([suspense(), loadShowcase()]) })

// Un seul jour à l'écran : celui de l'adresse s'il existe encore, sinon le plus proche
const days = computed(() => data.value?.days ?? [])
const day = computed({ get: () => (days.value.find((one) => one.date === route.query.jour) ?? days.value[0])?.date, set: (value) => { void change({ jour: value }) } })
const dishes = computed(() => days.value.find((one) => one.date === day.value)?.dishes ?? [])
// Peu de plats d'abord : une liste courte se lit, une liste sans fin décourage
const STEP = 8
const shown = ref(STEP)
watch([day, wanted], () => { shown.value = STEP })

/** Plats dont les commandes ferment dans la journée, quel que soit leur jour de livraison. */
const closing = computed(() => [...new Map(days.value.flatMap((one) => one.dishes).filter((dish) => dish.left > 0 && closesSoon(dish.closes_at)).map((dish) => [dish.sale_dish_id, dish])).values()].slice(0, 4))
/** Les mieux notées s'il y en a assez pour choisir, sinon toutes celles qui prennent des commandes. */
const sellers = computed(() => {
  const shops = showcase.value?.shops ?? []
  const best = shops.filter((shop) => (shop.rating?.average ?? 0) >= 4)
  return best.length >= 3 ? { title: 'Vendeuses bien notées', shops: best.slice(0, 4) } : { title: 'Les vendeuses', shops: shops.slice(0, 4) }
})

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
  <HomeCategoryPicker v-if="!text && (showcase?.categories.length ?? 0) > 1" v-model="category" :categories="showcase!.categories" />
  <QueryState :pending="isPending" :error @retry="refetch()">
    <UiEmpty v-if="!days.length" title="Aucune vente ouverte" text="Les vendeuses ouvrent souvent leurs ventes le lundi." :icon="UtensilsCrossed" />
    <template v-else>
      <UiNotice v-if="!data?.exact">Rien pour cette recherche. Voici ce qui se commande en ce moment.</UiNotice>
      <section aria-labelledby="jour" class="grid grid-cols-[minmax(0,1fr)] gap-3">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
          <h2 id="jour" class="text-sub font-bold">Quel jour voulez-vous manger ?</h2>
          <UiButton variant="secondary" @click="locate"><component :is="near ? X : LocateFixed" :size="20" aria-hidden="true" />{{ near ? 'Ne plus trier par distance' : 'Près de moi' }}</UiButton>
        </div>
        <UiNotice v-if="refused">Position introuvable. Choisissez plutôt une ville, en haut de la page.</UiNotice>
        <UiDayPicker v-model="day" label="Jour de livraison" :days="days.map((one) => dayChoice(one.date))" />
        <ul class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
          <li v-for="(dish, i) in dishes.slice(0, shown)" :key="dish.sale_dish_id">
            <UiDishCard :name="dish.name" :price="dish.price" :photo="dish.photo" :left="dish.left" :soon="closesSoon(dish.closes_at)" :details="details(dish)" :note="`Commandez avant ${sayMoment(dish.closes_at)}`" :href="dishLink(dish.sale_slug, dish.sale_dish_id)" sizes="(min-width: 1024px) 260px, 50vw" :eager="i < 4" />
          </li>
        </ul>
        <UiButton v-if="dishes.length > shown" variant="secondary" @click="shown += STEP">Voir plus de plats</UiButton>
      </section>
      <HomeCardRow v-if="!text && closing.length" v-slot="{ item }" title="Bientôt fermé" text="Les commandes s’arrêtent dans moins d’un jour." :icon="Timer" :items="closing" :item-key="(dish) => dish.sale_dish_id">
        <UiDishCard :name="item.name" :price="item.price" :photo="item.photo" :left="item.left" :details="item.shop_name" :note="`Commandez avant ${sayMoment(item.closes_at)}`" :href="dishLink(item.sale_slug, item.sale_dish_id)" sizes="(min-width: 1024px) 260px, 208px" />
      </HomeCardRow>
      <HomeCardRow v-if="!text && sellers.shops.length" v-slot="{ item }" :title="sellers.title" :icon="Star" :items="sellers.shops" :item-key="(shop) => shop.slug"><HomeShopCard :shop="item" /></HomeCardRow>
    </template>
  </QueryState>
</template>
