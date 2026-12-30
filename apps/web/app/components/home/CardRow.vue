<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 10:09
  @ Description: Une suite de cartes : on la fait glisser sur téléphone, elle tient sur une ligne sur ordinateur.
-->
<script setup lang="ts" generic="T">
import type { Component } from 'vue'

defineProps<{ title: string; text?: string; icon: Component; items: T[]; itemKey: (item: T) => string }>()
defineSlots<{ default: (props: { item: T }) => unknown }>()
</script>

<template>
  <section :aria-label="title" class="grid grid-cols-[minmax(0,1fr)] gap-3">
    <div class="grid gap-0.5"><IconTitle :icon>{{ title }}</IconTitle><p v-if="text" class="text-soft">{{ text }}</p></div>
    <!-- « relative » garde les textes cachés dans la rangée : sans lui, la page déborde -->
    <ul class="relative -mx-4 flex snap-x scroll-px-4 gap-3 overflow-x-auto px-4 pb-1 lg:mx-0 lg:grid lg:grid-cols-4 lg:gap-4 lg:px-0"><li v-for="item in items" :key="itemKey(item)" class="w-52 shrink-0 snap-start lg:w-auto"><slot :item /></li></ul>
  </section>
</template>
