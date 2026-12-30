<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 08:40
  @ Description: Recherche d'un plat ou d'une vendeuse, depuis n'importe quelle page.
-->
<script setup lang="ts">
import { Search } from '@lucide/vue'

const route = useRoute()
const typed = ref('')
// Le champ dit toujours ce que la page montre
watch(() => (route.path === '/' ? String(route.query.q ?? '') : ''), (text) => { typed.value = text }, { immediate: true })

/** Montre les résultats sur l'accueil, en gardant le jour et la ville s'il y en a. */
function find(): void {
  const kept = route.path === '/' ? route.query : {}
  void navigateTo({ path: '/', query: { ...kept, q: typed.value.trim() || undefined } })
}
</script>

<template>
  <form role="search" @submit.prevent="find">
    <div class="flex items-center rounded-control border-[1.5px] border-edge bg-page pl-3.5 focus-within:border-link focus-within:ring-2 focus-within:ring-link">
      <input v-model="typed" type="search" aria-label="Chercher un plat ou une vendeuse" placeholder="Un plat, une vendeuse…" maxlength="60" enterkeyhint="search" class="h-12 w-full min-w-0 bg-transparent outline-none placeholder:text-soft" />
      <button type="submit" aria-label="Chercher" class="grid size-12 shrink-0 place-items-center text-link"><Search :size="22" aria-hidden="true" /></button>
    </div>
  </form>
</template>
