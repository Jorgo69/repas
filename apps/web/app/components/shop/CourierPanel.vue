<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:22
  @ Description: Confier des livraisons : choisir les commandes, faire le lien, l'envoyer ou le couper.
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 14:08
-->
<script setup lang="ts">
import { myShopCourierLinksDestroy, myShopCourierLinksStore, useAction, type MyShopSalesOrders200 } from '@repas/contracts'
import { UiButton, UiCard, UiChoice, UiDialog, UiInput, UiNotice, UiPhoneInput, showToast } from '@repas/ui'
import { Bike } from '@lucide/vue'

const props = defineProps<{ saleId: string; shopName: string; orders: ShopOrder[]; couriers: MyShopSalesOrders200['couriers'] }>()
const emit = defineEmits<{ changed: [] }>()
const choosing = ref(false)
const picked = ref<string[]>([])
const name = ref('')
const phone = ref('')
const free = computed(() => props.orders.filter((order) => order.mode === 'delivery' && isRunning(order)))

/** Ouvre avec les commandes que personne n'a encore. */
function choose(): void {
  const alone = free.value.filter((order) => !order.courier_link_id || order.problem)
  picked.value = (alone.length ? alone : free.value).map((order) => order.id)
  choosing.value = true
}

const entrust = useAction(async (self: boolean) => {
  const { url } = await myShopCourierLinksStore(props.saleId, { courier_name: self ? props.shopName : name.value, courier_phone: self ? null : phone.value || null, order_ids: picked.value })
  choosing.value = false
  if (self) return navigateTo(new URL(url).pathname)
  emit('changed')
  showToast({ text: 'Lien prêt. Envoyez-le.' })
})
const cut = useAction(async (id: string) => { await myShopCourierLinksDestroy(id); emit('changed'); showToast({ text: 'Lien coupé' }) })

/** Message prêt pour WhatsApp. */
function message(url: string): string {
  return `https://wa.me/?text=${encodeURIComponent(`Vos livraisons pour ${props.shopName} : ${url}`)}`
}
</script>

<template>
  <section v-if="free.length || couriers.length" class="grid gap-3">
    <UiCard v-for="courier in couriers" :key="courier.id" class="grid gap-2">
      <b>{{ courier.name }}, {{ orders.filter((order) => order.courier_link_id === courier.id).length }} commande(s)</b>
      <p v-if="!courier.is_active" class="text-soft">Lien terminé</p>
      <div v-else class="flex flex-wrap gap-2"><UiButton variant="share" :href="message(courier.url)">Envoyer le lien</UiButton><UiButton variant="danger" :pending="cut.pending.value" @click="cut.run(courier.id)">Couper le lien</UiButton></div>
    </UiCard>
    <UiButton v-if="free.length" variant="secondary" block @click="choose"><Bike :size="20" aria-hidden="true" />Organiser la livraison</UiButton>
    <UiDialog v-model:open="choosing" title="Qui livre ces commandes ?" sheet>
      <fieldset><legend class="sr-only">Commandes à confier</legend><UiChoice v-for="order in free" :key="order.id" v-model="picked" :value="order.id" :label="order.name" :help="order.place?.landmark ?? order.place?.description" /></fieldset>
      <UiButton block :disabled="!picked.length" :pending="entrust.pending.value" @click="entrust.run(true)">Je livre moi-même</UiButton>
      <p class="text-center text-soft">ou une autre personne :</p>
      <UiInput v-model="name" label="Son nom" :maxlength="80" :error="entrust.field('courier_name')" />
      <UiPhoneInput v-model="phone" label="Son numéro" optional :error="entrust.field('courier_phone')" />
      <UiNotice v-if="entrust.message.value" tone="error">{{ entrust.message.value }}</UiNotice>
      <UiButton variant="secondary" block :disabled="!picked.length || name.trim().length < 2" :pending="entrust.pending.value" @click="entrust.run(false)">Faire son lien</UiButton>
    </UiDialog>
  </section>
</template>
