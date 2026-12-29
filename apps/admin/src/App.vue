<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Cadre du back-office : menu selon les rôles, page et notifications.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 23:45
-->
<script setup lang="ts">
import { teamSessionsDestroy } from '@repas/contracts'
import { UiButton, UiToaster } from '@repas/ui'
import { computed } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { hasRole, member } from './session'

const route = useRoute()
const router = useRouter()
const menu = computed(() => router.getRoutes().filter(({ meta }) => meta.menu && (!meta.roles || hasRole(...meta.roles))).sort((a, b) => a.meta.menu! - b.meta.menu!))

/** Ferme la session et revient à la connexion. */
async function leave(): Promise<void> {
  await teamSessionsDestroy()
  member.value = null
  await router.push('/connexion')
}
</script>

<template>
  <RouterView v-if="route.meta.public" />
  <div v-else-if="member" class="grid min-h-dvh grid-cols-1 max-lg:grid-rows-[auto_1fr] lg:grid-cols-[220px_minmax(0,1fr)]">
    <aside class="flex flex-col gap-1 border-line bg-block p-3 max-lg:border-b lg:border-r">
      <nav aria-label="Menu" class="flex gap-1 overflow-x-auto lg:flex-col">
        <RouterLink
          v-for="page in menu"
          :key="page.path"
          :to="page.path"
          class="flex min-h-12 shrink-0 items-center rounded-control px-3 text-ink no-underline aria-[current=page]:bg-action aria-[current=page]:font-semibold aria-[current=page]:text-on-action"
        >
          {{ page.meta.title }}
        </RouterLink>
      </nav>
      <div class="mt-auto flex items-center justify-between gap-2 lg:block">
        <p class="px-3 text-help text-soft">{{ member.name }}</p>
        <UiButton variant="quiet" :action="leave">Sortir</UiButton>
      </div>
    </aside>
    <main class="grid grid-cols-1 content-start gap-5 p-4 lg:p-6">
      <h1 class="text-title font-bold">{{ route.meta.title }}</h1>
      <RouterView />
    </main>
  </div>
  <UiToaster />
</template>
