<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:25
  @ Description: Connexion de l'équipe : mot de passe, puis code de l'application d'authentification.
-->
<script setup lang="ts">
import { teamSessionsStore, useAction, type TeamSessionsStore200 } from '@repas/contracts'
import { UiButton, UiCodeInput, UiInput, UiNotice } from '@repas/ui'
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import QrCode from '../components/QrCode.vue'
import { loadMember } from '../session'

const route = useRoute()
const router = useRouter()
const email = ref('')
const password = ref('')
const code = ref('')
const step = ref<TeamSessionsStore200 | null>(null)

const login = useAction(async () => {
  const answer = await teamSessionsStore({ email: email.value, password: password.value, code: code.value || null })
  if (answer.step !== 'open') {
    step.value = answer
    return
  }
  await loadMember()
  const back = String(route.query.retour ?? '/')
  // Seulement une adresse de ce site
  await router.push(/^\/(?!\/)/.test(back) ? back : '/')
})
</script>

<template>
  <main class="mx-auto grid min-h-dvh max-w-90 content-center gap-5 p-4">
    <h1 class="text-title font-bold">Back-office</h1>
    <form class="grid gap-4" @submit.prevent="login.run()">
      <template v-if="!step">
        <UiInput v-model="email" label="Email" type="email" autocomplete="username" :error="login.field('email')" />
        <UiInput v-model="password" label="Mot de passe" type="password" autocomplete="current-password" :error="login.field('password')" />
      </template>
      <template v-else>
        <div v-if="step.step === 'setup'" class="grid gap-3">
          <p>Première connexion. Scannez ce code avec une application comme Google Authenticator.</p>
          <QrCode :text="step.uri ?? ''" label="Code à scanner" />
          <p class="text-help text-soft">Sans caméra, tapez cette clé :<br /><code class="break-all text-ink">{{ step.secret }}</code></p>
        </div>
        <UiCodeInput v-model="code" label="Code de l'application" @complete="login.run()" />
      </template>
      <UiNotice v-if="login.message.value" tone="error">{{ login.message.value }}</UiNotice>
      <UiButton type="submit" block :pending="login.pending.value">{{ step ? 'Entrer' : 'Continuer' }}</UiButton>
    </form>
  </main>
</template>
