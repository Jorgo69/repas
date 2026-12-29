<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:12
  @ Description: Planche : fenêtres, étapes, onglets et tableau du back-office.
-->
<script setup lang="ts">
import { House, Search, ShoppingBag } from '@lucide/vue'
import { UiButton, UiDialog, UiPill, UiSteps, UiTabBar, UiTable, UiTimeline, UiToaster, showToast } from '@repas/ui'

const tabs = [{ href: '#accueil', label: 'Accueil', icon: House }, { href: '#chercher', label: 'Chercher', icon: Search }, { href: '#commandes', label: 'Commandes', icon: ShoppingBag, badge: 2 }]
const rows = [{ id: '1', shop: 'Chez Afi', reference: 'RT-2027-000014', amount: '57 400 F' }, { id: '2', shop: 'Chez Rose', reference: 'RT-2027-000013', amount: '22 000 F' }]
</script>

<template>
  <DemoGroup title="Fenêtres et navigation">
    <div class="grid gap-2.5">
      <UiDialog title="Annuler cette vente ?" text="12 clients ont payé. Notre équipe s'occupera de leur rendre 48 000 F.">
        <template #trigger><UiButton variant="danger">Annuler la vente</UiButton></template>
        <template #default="{ close }"><UiButton variant="danger" block @click="close">Annuler la vente</UiButton><UiButton block @click="close">Garder la vente</UiButton></template>
      </UiDialog>
      <UiButton variant="secondary" @click="showToast({ text: 'Semaine sautée', actionLabel: 'Annuler', action: () => {} })">Montrer une notification</UiButton>
    </div>
    <div class="grid gap-4"><UiSteps :current="2" :total="3" /><UiTimeline :steps="[{ label: 'Payée', done: true, when: '11 h 42' }, { label: 'En préparation', done: true }, { label: 'En route', done: false }]" /></div>
    <UiTabBar label="Onglets du client" :tabs current="#accueil" />
  </DemoGroup>
  <DemoGroup title="Back-office">
    <UiTable class="col-span-full" caption="Retraits demandés" :rows :columns="[{ key: 'shop', label: 'Boutique', value: (r) => r.shop }, { key: 'reference', label: 'Référence', value: (r) => r.reference }, { key: 'amount', label: 'Montant', end: true, value: (r) => r.amount }, { key: 'state', label: 'État' }, { key: 'act', label: 'Action', end: true }]">
      <template #state><UiPill state="requested" /></template>
      <template #act="{ row }"><UiButton :label="`Prendre le retrait de ${row.shop}`">Prendre</UiButton></template>
    </UiTable>
  </DemoGroup>
  <UiToaster />
</template>
