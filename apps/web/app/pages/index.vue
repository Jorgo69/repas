<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:06
  @ Description: Accueil provisoire, remplacé par « Cette semaine » au lot 6.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:25
-->
<script setup lang="ts">
import { UiButton } from '@repas/ui'

const { public: { appName } } = useRuntimeConfig()
useHead({ title: appName })
</script>

<template>
  <h1 class="text-title font-bold">Des plats faits maison, préparés pour vous</h1>
  <p class="text-soft">Les ventes de la semaine arrivent ici.</p>
  <UiButton href="/vendre" variant="secondary">Je vends des plats</UiButton>
</template>
