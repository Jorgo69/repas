<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mercredi 30 Décembre 2026 14:13
  @ Description: Où joindre la personne : elle choisit numéro ou email, puis un seul champ, fait pour ce choix.
-->
<script setup lang="ts">
import { UiInput, UiPhoneInput, UiSegmented } from '@repas/ui'
import { Mail, Smartphone } from '@lucide/vue'

defineProps<{ error?: string | null }>()
/** Le numéro complet, ou l'email. Vide tant que rien de valable n'est écrit. */
const contact = defineModel<string>({ required: true })
const kind = defineModel<'phone' | 'email'>('kind', { default: 'phone' })
// Gardés à part : changer d'avis puis revenir ne fait rien perdre
const phone = ref(kind.value === 'phone' ? contact.value : '')
const email = ref(kind.value === 'email' ? contact.value : '')
watch([kind, phone, email], () => (contact.value = kind.value === 'phone' ? phone.value : email.value.trim()))
</script>

<template>
  <div class="grid gap-4">
    <UiSegmented v-model="kind" label="Numéro ou email" :options="[{ value: 'phone', label: 'Par numéro', icon: Smartphone }, { value: 'email', label: 'Par email', icon: Mail }]" />
    <UiPhoneInput v-if="kind === 'phone'" v-model="phone" label="Votre numéro" :error />
    <UiInput v-else v-model="email" label="Votre email" type="email" inputmode="email" autocomplete="email" placeholder="nom@exemple.com" :maxlength="120" :error><template #before><Mail :size="20" class="shrink-0 text-soft" aria-hidden="true" /></template></UiInput>
  </div>
</template>
