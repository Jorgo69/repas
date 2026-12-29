<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:09
  @ Description: La bande de la semaine, notre signature : sept jours, quand on commande et quand on reçoit. Se règle au doigt ou se lit seulement.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mardi 29 Décembre 2026 22:52
-->
<script setup lang="ts">
import { DAYS, nextRole, roleLabel, roleSentence, type DayRole } from '../week.ts'

defineProps<{ readonly?: boolean }>()
const days = defineModel<DayRole[]>({ required: true })
const colors = { order: 'bg-action text-on-action', delivery: 'bg-maize text-on-maize', both: 'bg-linear-to-b from-action from-50% to-maize to-50% text-on-action' }

/** Fait passer un jour à son rôle suivant. */
function turn(index: number): void {
  days.value = days.value.map((role, i) => (i === index ? nextRole(role) : role))
}
</script>

<template>
  <div class="grid gap-2">
    <div role="group" aria-label="La semaine" class="grid grid-cols-7 gap-[3px]">
      <component
        :is="readonly ? 'div' : 'button'"
        v-for="(role, i) in days"
        :key="i"
        :type="readonly ? undefined : 'button'"
        :role="readonly ? 'img' : undefined"
        :aria-label="readonly ? `${DAYS[i]} : ${roleSentence(role)}` : undefined"
        class="grid min-h-16 content-center justify-items-center rounded-[10px] font-bold"
        :class="role ? colors[role] : 'bg-block text-soft'"
        @click="readonly || turn(i)"
      >
        <span v-if="!readonly" class="sr-only">{{ DAYS[i] }} : {{ roleSentence(role) }}</span>
        <span aria-hidden="true">{{ DAYS[i]?.[0] }}</span>
        <span aria-hidden="true" class="min-h-5 text-help font-medium tracking-tight" :class="role === 'both' && 'text-on-maize'">{{ roleLabel(role) }}</span>
      </component>
    </div>
    <p class="text-help text-soft">Prune : on commande. Jaune : on reçoit.</p>
  </div>
</template>
