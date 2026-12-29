<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:12
  @ Description: Planche des vrais composants, dans tous leurs états. Fermée aux moteurs de recherche.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:25
-->
<script setup lang="ts">
import { UiButton, currentTheme, setTheme } from '@repas/ui'

definePageMeta({ layout: false })
useHead({ title: 'Composants', meta: [{ name: 'robots', content: 'noindex' }] })

/** Passe du thème clair au sombre, et inversement. */
function toggleTheme(): void {
  setTheme(currentTheme() === 'dark' ? 'light' : 'dark')
}
</script>

<template>
  <main class="mx-auto grid max-w-310 gap-10 px-4 py-5">
    <header class="flex items-center justify-between gap-3">
      <div>
        <h1 class="text-title font-bold">Composants</h1>
        <p class="text-help text-soft">Tout ce qui sert à construire un écran, avec ses états.</p>
      </div>
      <UiButton variant="secondary" @click="toggleTheme">Changer de thème</UiButton>
    </header>
    <DemoActions />
    <DemoForms />
    <DemoContent />
    <DemoNavigation />
  </main>
</template>
