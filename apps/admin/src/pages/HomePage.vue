<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: « À faire » : ce qui attend l'équipe. Se remplit avec les lots suivants.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 21:32
-->
<script setup lang="ts">
import { UiEmpty } from '@repas/ui'
import { member } from '../session'
</script>

<template>
  <UiEmpty :title="`Rien n'attend, ${member?.name}`" text="Les comptes à vérifier, les retraits et les demandes d'aide arriveront ici." />
</template>
