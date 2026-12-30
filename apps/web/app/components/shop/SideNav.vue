<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 13:54
  @ Description: Menu de l'espace vendeuse sur grand écran, toujours visible à gauche.
-->
<script setup lang="ts">
import { ArrowUpRight, CircleUser, CookingPot } from '@lucide/vue'
import type { Component } from 'vue'

defineProps<{ links: { href: string; label: string; icon: Component; badge?: number }[]; current: string; shop?: string; /** Page publique, une fois la boutique validée */ page?: string | null }>()
const { public: { appName } } = useRuntimeConfig()
</script>

<template>
  <aside class="sticky top-0 hidden h-dvh flex-col gap-5 overflow-y-auto border-r border-line px-3 py-4 lg:flex print:hidden">
    <div class="px-3">
      <NuxtLink to="/" class="flex min-h-12 items-center gap-2 text-title font-bold text-link no-underline"><CookingPot :size="28" aria-hidden="true" />{{ appName }}</NuxtLink>
      <p v-if="shop" class="font-semibold wrap-anywhere">{{ shop }}</p>
    </div>
    <nav aria-label="Ma boutique" class="grid gap-1">
      <NuxtLink v-for="link in links" :key="link.href" :to="link.href" :aria-current="link.href === current ? 'page' : undefined" class="flex min-h-12 items-center gap-3 rounded-control px-3 text-ink no-underline hover:bg-block aria-[current=page]:bg-block aria-[current=page]:font-bold aria-[current=page]:text-link">
        <component :is="link.icon" :size="22" aria-hidden="true" />{{ link.label }}<span v-if="link.badge" class="ml-auto min-w-6 rounded-full bg-maize px-1.5 text-center text-help leading-6 font-bold text-on-maize tabular-nums">{{ link.badge }}</span>
      </NuxtLink>
    </nav>
    <div class="mt-auto grid gap-1 border-t border-line pt-3">
      <NuxtLink v-if="page" :to="page" class="flex min-h-12 items-center gap-3 rounded-control px-3 text-ink no-underline hover:bg-block"><ArrowUpRight :size="22" aria-hidden="true" />Voir côté client</NuxtLink>
      <NuxtLink to="/compte" class="flex min-h-12 items-center gap-3 rounded-control px-3 text-ink no-underline hover:bg-block"><CircleUser :size="22" aria-hidden="true" />Mon compte</NuxtLink>
    </div>
  </aside>
</template>
