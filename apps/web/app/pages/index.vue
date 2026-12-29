<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:06
  @ Description: Accueil provisoire, remplacé par « Cette semaine » au lot 6.
-->
<script setup lang="ts">
const { public: { appName } } = useRuntimeConfig()
useHead({ title: appName })
</script>

<template>
  <main>
    <h1>{{ appName }}</h1>
  </main>
</template>
