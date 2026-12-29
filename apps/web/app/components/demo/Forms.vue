<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:12
  @ Description: Planche : champs, choix et semaine.
-->
<script setup lang="ts">
import { Search } from '@lucide/vue'
import { UiChoice, UiCodeInput, UiCounter, UiInput, UiMoneyInput, UiPhoneInput, UiSegmented, UiSelect, UiWeekBand, type DayRole } from '@repas/ui'

const price = ref<number | null>(1500)
const extras = ref(['fish'])
const how = ref('delivery')
const delivers = ref(true)
const count = ref(2)
const day = ref<'sat' | 'sun'>('sat')
const category = ref('riz')
const week = ref<DayRole[]>(['order', 'order', 'order', 'order', 'order', 'delivery', 'delivery'])
</script>

<template>
  <DemoGroup title="Champs">
    <UiInput label="Nom de la boutique" help="C'est le seul nom que vos clients voient." model-value="Chez Afi" />
    <UiPhoneInput label="Téléphone" model-value="+2290197000000" />
    <UiMoneyInput v-model="price" label="Prix" />
    <UiCodeInput model-value="482716" />
    <UiInput label="Chercher un plat" placeholder="Atassi, Amiwo"><template #before><Search :size="20" /></template></UiInput>
    <UiInput label="Description" model-value="Appelez le 01 97 00 00 00" error="Enlevez le numéro : vos clients commandent ici." />
    <UiInput label="Votre indication" multiline model-value="Portail bleu, en face de la pharmacie" />
    <UiSelect v-model="category" label="Catégorie" :options="[{ value: 'riz', label: 'Plats de riz' }, { value: 'mais', label: 'Pâtes de maïs' }, { value: 'grill', label: 'Grillades' }]" />
  </DemoGroup>
  <DemoGroup title="Choix">
    <div><UiChoice v-model="extras" value="fish" label="Poisson frit" aside="+ 500 F" /><UiChoice v-model="extras" value="egg" label="Œuf" aside="+ 200 F" /><UiChoice label="Fromage" aside="épuisé" disabled /></div>
    <div><UiChoice v-model="how" type="radio" name="how" value="delivery" label="Livraison" aside="500 F" /><UiChoice v-model="how" type="radio" name="how" value="pickup" label="Retrait sur place" aside="0 F" /></div>
    <UiChoice v-model="delivers" type="switch" label="Je livre" help="Vos clients peuvent aussi passer chercher." />
    <div class="grid gap-3"><UiCounter v-model="count" label="Quantité" :min="1" :max="8" /><UiSegmented v-model="day" label="Jour" :options="[{ value: 'sat', label: 'Samedi' }, { value: 'sun', label: 'Dimanche' }]" /></div>
    <UiWeekBand v-model="week" />
  </DemoGroup>
</template>
