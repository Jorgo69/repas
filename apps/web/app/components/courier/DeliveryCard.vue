<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Une livraison : trouver la porte, appeler, remettre avec le code.
-->
<script setup lang="ts">
import { UiButton, UiCard, UiChoice, UiCodeInput, UiDialog, UiPill } from '@repas/ui'
import { MapPin, Phone } from '@lucide/vue'
import type { CourierShow200 } from '@repas/contracts'

export type Delivery = CourierShow200['deliveries'][number]
const props = defineProps<{ delivery: Delivery; waiting: boolean }>()
const emit = defineEmits<{ act: [action: 'start' | 'handover' | 'absent', code?: string]; problem: [kind: 'not_found' | 'accident' | 'other']; position: [] }>()
const handing = ref(false)
const failing = ref(false)
const code = ref('')
const kind = ref<'not_found' | 'accident' | 'other'>('not_found')
const map = computed(() => directions(props.delivery.place))
const isOpen = computed(() => ['paid', 'preparing', 'on_the_way'].includes(props.delivery.status))

/** Remet : l'envoi peut attendre le réseau, le livreur continue sa route. */
function hand(typed?: string): void {
  emit('act', 'handover', typed)
  handing.value = false
  code.value = ''
}
</script>

<template>
  <UiCard class="grid gap-3">
    <div class="flex items-start justify-between gap-3"><b class="text-sub">{{ delivery.name }}</b><UiPill :state="delivery.status" /></div>
    <template v-if="isOpen && delivery.place">
      <p class="text-sub">{{ delivery.place.description }}</p>
      <p v-if="delivery.place.landmark" class="text-soft">Près de {{ delivery.place.landmark }}{{ delivery.place.is_exact ? '' : ', lieu approximatif' }}</p>
      <p class="text-soft">{{ delivery.items.map((item) => `${item.quantity} ${item.name}`).join(', ') }}, déjà payé</p>
      <div class="grid grid-cols-2 gap-2">
        <UiButton variant="secondary" :href="`tel:${delivery.phone}`"><Phone :size="20" aria-hidden="true" />Appeler</UiButton>
        <UiButton v-if="map" variant="secondary" :href="map"><MapPin :size="20" aria-hidden="true" />Itinéraire</UiButton>
      </div>
      <UiButton v-if="!delivery.place.is_exact" variant="quiet" @click="emit('position')">Demander sa position</UiButton>
      <UiButton v-if="delivery.status !== 'on_the_way'" block @click="emit('act', 'start')">Je pars</UiButton>
      <UiButton v-else block @click="handing = true">Remettre le plat</UiButton>
      <UiButton variant="quiet" @click="failing = true">J’ai un problème</UiButton>
    </template>
    <p v-if="waiting" class="text-help text-soft">Sera envoyé au retour du réseau.</p>
    <UiDialog v-model:open="handing" :title="`Remettre à ${delivery.name}`" text="Tout est payé : ne prenez pas d’argent. Demandez son code." sheet>
      <UiCodeInput v-model="code" label="Code du client" :length="4" @complete="hand" />
      <UiButton variant="secondary" block @click="hand()">Livré sans code</UiButton>
      <UiButton variant="quiet" block @click="emit('act', 'absent'); handing = false">Le client est absent</UiButton>
    </UiDialog>
    <UiDialog v-model:open="failing" title="Que se passe-t-il ?" text="La vendeuse est prévenue et reprend la commande." sheet>
      <div role="radiogroup" aria-label="Problème">
        <UiChoice v-model="kind" type="radio" name="probleme" value="not_found" label="Je ne trouve pas" />
        <UiChoice v-model="kind" type="radio" name="probleme" value="accident" label="Plat renversé ou panne" />
        <UiChoice v-model="kind" type="radio" name="probleme" value="other" label="Autre chose" />
      </div>
      <UiButton block @click="emit('problem', kind); failing = false">Prévenir la vendeuse</UiButton>
    </UiDialog>
  </UiCard>
</template>
