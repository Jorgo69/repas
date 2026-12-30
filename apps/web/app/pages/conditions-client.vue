<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 23:11
  @ Description: Conditions du client, en français facile (docs/infos-utilisateurs.md).
  @ Modified by: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Modified time: Mercredi 30 Décembre 2026 16:11
-->
<script setup lang="ts">
const PARTS: [string, string[]][] = [
  ['Avant de payer', [
    'Vous payez tout maintenant. Le prix affiché comprend la livraison et les frais de paiement.',
    'Vous pouvez annuler avant l’heure limite. On vous rend votre argent, sauf les frais de paiement.',
    'Après l’heure limite, la vendeuse achète et prépare. On ne rembourse plus, sauf si elle est d’accord.',
    'Si la vendeuse annule, on vous rend tout, avec les frais.'
  ]],
  ['Votre adresse et votre téléphone', [
    'Expliquez votre adresse comme au téléphone. La position GPS n’est pas obligatoire, mais elle aide le livreur.',
    'La vendeuse et le livreur voient votre nom, votre numéro et votre adresse, seulement pour cette commande.',
    'Nous gardons un numéro qui reconnaît votre appareil, pour éviter la fraude.'
  ]],
  ['À la livraison', [
    'Donnez votre code seulement quand vous avez le plat en main.',
    'Si vous êtes absent, le plat n’est pas remboursé.'
  ]],
  ['S’il y a un problème', [
    'Dites-le ici, sur votre commande. Notre équipe regarde et s’en occupe elle-même.',
    'Le plat n’est pas venu ? On vous rend tout votre argent.',
    'Le plat n’est pas bon ou pas complet ? Dites-le vite, avec une photo, si possible dans les 24 heures. Vous avez 15 jours ouvrables pour réclamer.',
    'Vous choisissez : une partie de l’argent, tout l’argent, ou un autre plat.'
  ]],
]
</script>

<template>
  <PageTitle title="Commander ici : vos règles" />
  <section v-for="[title, lines] in PARTS" :key="title" class="grid gap-2">
    <h2 class="text-sub font-bold">{{ title }}</h2>
    <ul class="grid list-disc gap-1.5 pl-5"><li v-for="line in lines" :key="line">{{ line }}</li></ul>
  </section>
  <p class="text-help text-soft">Position des repères : © les contributeurs d’<a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="text-link underline">OpenStreetMap</a>.</p>
</template>
