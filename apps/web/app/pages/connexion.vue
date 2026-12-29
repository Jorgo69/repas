<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Connexion par code, avec un numéro ou un email. Le même geste crée le compte.
-->
<script setup lang="ts">
import { getMeShowQueryKey, loginCodesStore, sessionsStore, useAction } from '@repas/contracts'
import { UiButton, UiCodeInput, UiInput, UiNotice, UiPhoneInput, readablePhone } from '@repas/ui'

const RESEND_AFTER = 30
const route = useRoute()
const { $queryClient } = useNuxtApp()
const byEmail = ref(false)
const phone = ref('')
const email = ref('')
const code = ref('')
const step = ref<'contact' | 'code'>('contact')
const wait = ref(0)
const contact = computed(() => (byEmail.value ? email.value.trim() : phone.value))
let timer: ReturnType<typeof setInterval> | undefined
onUnmounted(() => clearInterval(timer))

/** Compte les secondes avant de pouvoir redemander un code. */
function startWait(): void {
  clearInterval(timer)
  wait.value = RESEND_AFTER
  timer = setInterval(() => { if (--wait.value <= 0) clearInterval(timer) }, 1000)
}

const ask = useAction(async () => {
  await loginCodesStore({ contact: contact.value })
  code.value = ''
  open.error.value = null
  step.value = 'code'
  startWait()
})

const open = useAction(async () => {
  await sessionsStore({ contact: contact.value, code: code.value })
  await $queryClient.invalidateQueries({ queryKey: getMeShowQueryKey() })
  // Seulement une page de ce site : un lien piégé ne peut pas emmener ailleurs
  const back = String(route.query.retour ?? '')
  await navigateTo(/^\/(?![/\\])/.test(back) ? back : '/compte', { replace: true })
})
</script>

<template>
  <PageTitle v-if="step === 'contact'" title="Connexion" text="On vous envoie un code. Pas de mot de passe à retenir." />
  <PageTitle v-else title="Votre code" :text="`Envoyé à ${byEmail ? email : readablePhone(phone)}`" />
  <form v-if="step === 'contact'" class="grid gap-4" @submit.prevent="ask.run()">
    <UiInput v-if="byEmail" v-model="email" label="Email" type="email" autocomplete="email" :error="ask.field('contact')" />
    <UiPhoneInput v-else v-model="phone" label="Votre numéro" :error="ask.field('contact')" />
    <UiNotice v-if="ask.message.value && !ask.field('contact')" tone="error">{{ ask.message.value }}</UiNotice>
    <UiButton type="submit" block :pending="ask.pending.value" :disabled="!contact">Recevoir mon code</UiButton>
    <UiButton variant="quiet" @click="byEmail = !byEmail">{{ byEmail ? 'Utiliser mon numéro' : 'Utiliser mon email' }}</UiButton>
  </form>
  <form v-else class="grid gap-4" @submit.prevent="open.run()">
    <UiCodeInput v-model="code" :error="open.message.value" @complete="open.run()" />
    <UiButton type="submit" block :pending="open.pending.value" :disabled="code.length < 6">Continuer</UiButton>
    <UiNotice v-if="ask.message.value" tone="error">{{ ask.message.value }}</UiNotice>
    <UiButton variant="quiet" :disabled="wait > 0" :pending="ask.pending.value" @click="ask.run()">{{ wait > 0 ? `Renvoyer le code dans ${wait} s` : 'Renvoyer le code' }}</UiButton>
    <UiButton variant="quiet" @click="step = 'contact'">Changer {{ byEmail ? 'd’email' : 'de numéro' }}</UiButton>
  </form>
</template>
