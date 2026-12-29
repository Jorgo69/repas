<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 22:11
  @ Description: Conditions de la vendeuse, en français facile (docs/infos-utilisateurs.md).
-->
<script setup lang="ts">
const PARTS: [string, string[]][] = [
  ['Votre argent', [
    'Le client paie sur la plateforme. Vous voyez votre part dans « Mes gains ».',
    'Quand le plat est livré, vous pouvez demander votre argent quand vous voulez.',
    'Ne prenez jamais l’argent du client en main propre.'
  ]],
  ['Vos commandes', [
    'Vous ne pouvez pas livrer ? Prévenez au moins 24 heures avant. Le client est remboursé.',
    'Si le client est remboursé à cause de vous et que vous avez déjà pris l’argent, la somme est retirée de vos prochains gains.'
  ]],
  ['Vos photos et vos textes', [
    'Ne mettez pas de numéro, d’email ou de lien. Ils seront refusés.',
    'Mettez vos propres photos. Ne prenez pas celles d’une autre personne.'
  ]],
  ['Vos prix', [
    'Vous fixez le prix de vos plats.',
    'Pour la livraison, vous gardez nos prix ou vous mettez les vôtres.'
  ]],
  ['Ce que la loi vous demande', [
    'Faites une visite médicale tous les 6 mois si vous touchez à la nourriture.',
    'Ne cuisinez pas si vous avez une maladie de la peau, des poumons ou du ventre.',
    'Portez une blouse et une bavette. Utilisez de l’eau potable.',
    'Gardez tout propre. Emballez ou couvrez toujours les plats.',
    'Celui qui ne respecte pas l’hygiène risque une amende et même la prison.',
    'Nous ne vous demandons pas de certificat médical. Mais la loi peut vous le demander.'
  ]],
  ['Votre pièce d’identité', [
    'Nous la demandons pour savoir qui vend. C’est obligatoire.',
    'Seule notre équipe la voit. Vos clients ne la voient jamais.'
  ]],
]
</script>

<template>
  <PageTitle title="Vendre ici : vos règles" />
  <section v-for="[title, lines] in PARTS" :key="title" class="grid gap-2">
    <h2 class="text-sub font-bold">{{ title }}</h2>
    <ul class="grid list-disc gap-1.5 pl-5"><li v-for="line in lines" :key="line">{{ line }}</li></ul>
  </section>
</template>
