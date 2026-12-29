/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:14
 * @ Description: Parcours de la vendeuse : ouvrir sa boutique, composer un Atassi, être validée par l'équipe.
 */

import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { draw } from './drawing.ts'
import { lastMessage, newPhone } from './person.ts'
import { openTeam } from './team.ts'

test.setTimeout(90_000)

/** Aucun défaut d'accessibilité, et rien ne dépasse de l'écran. */
async function sound(page: Page, name: string): Promise<void> {
  await page.waitForLoadState('networkidle')
  const { violations } = await new AxeBuilder({ page }).analyze()
  expect(violations.map((one) => `${one.id} : ${one.nodes[0]?.html}`), name).toEqual([])
  expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth), `${name} dépasse`).toBeLessThanOrEqual(0)
  await page.screenshot({ path: `test-results/vendeuse-${name}-${test.info().project.name}.png`, fullPage: true })
}

test('ouvre sa boutique, compose un Atassi, et l’équipe valide', async ({ page, request, browser }) => {
  const phone = newPhone()
  const shop = `Chez Afi ${phone.slice(-5)}`
  const seed = Number(phone.slice(-6)) + 1
  await page.goto('/vendre')
  await sound(page, 'vendre')
  await page.getByRole('link', { name: 'Ouvrir ma boutique' }).click()

  // Connexion, puis retour à la page voulue
  await page.getByLabel('Votre numéro').fill(phone)
  await page.getByRole('button', { name: 'Recevoir mon code' }).click()
  await expect(page.getByRole('heading', { name: 'Votre code' })).toBeVisible()
  await page.getByLabel('Code reçu').fill((await lastMessage(request, phone)).match(/\b\d{6}\b/)![0])

  await expect(page.getByRole('heading', { name: 'Votre boutique' })).toBeVisible()
  await page.getByLabel('Nom de la boutique').fill('Afi 01 97 11 22 33')
  await expect(page.getByText('Enlevez le numéro, l’email ou le lien.')).toBeVisible()
  await page.getByLabel('Nom de la boutique').fill(shop)
  await page.getByLabel('Ville').click()
  await page.getByRole('radio', { name: 'Cotonou' }).click()
  await page.getByLabel('Où cuisinez-vous ?').fill('Portail bleu, en face de la pharmacie')
  // Rien n'est perdu si la page se recharge
  await page.reload()
  await expect(page.getByLabel('Nom de la boutique')).toHaveValue(shop)
  await page.getByLabel('Repère connu').fill('etoile')
  await page.getByRole('button', { name: 'Place de l’Étoile Rouge' }).click()
  await sound(page, 'ouvrir')
  await page.getByRole('button', { name: 'Continuer' }).click()

  await page.getByLabel('Photo de votre pièce').setInputFiles({ name: 'cip.jpg', mimeType: 'image/jpeg', buffer: await draw(page, seed, 'REPUBLIQUE DU BENIN') })
  await page.getByLabel('Nom écrit sur la pièce').fill('Afi Dossou')
  await page.getByLabel('J’accepte les règles').check()
  await sound(page, 'piece')
  await page.getByRole('button', { name: 'Envoyer ma pièce' }).click()
  await page.getByLabel('Numéro Mobile Money').fill(phone)
  await page.getByLabel('Nom du titulaire').fill('Afi Dossou')
  await page.getByRole('button', { name: 'Enregistrer ce numéro' }).click()

  // Premier plat, à partir du modèle
  await page.getByRole('button', { name: 'Atassi', exact: true }).click()
  await page.getByRole('button', { name: 'Enlever Fromage peulh' }).click()
  await page.getByLabel('Votre prix').fill('100000')
  await sound(page, 'plat')
  await page.getByRole('button', { name: 'Ajouter ce plat' }).click()
  await expect(page.getByRole('dialog', { name: /C’est bien 100.000/ })).toBeVisible()
  await page.getByRole('button', { name: 'Corriger' }).click()
  await page.getByLabel('Votre prix').fill('1200')
  await page.getByRole('button', { name: 'Ajouter ce plat' }).click()
  await page.getByRole('link', { name: /Atassi/ }).click()
  await expect(page.getByRole('group', { name: 'Protéine' }).getByRole('textbox', { name: /^Choix/ })).toHaveCount(3)
  await page.getByRole('link', { name: 'Retour' }).click()
  await sound(page, 'plats')

  await page.getByRole('link', { name: 'Livraison' }).click()
  await page.getByText('Mes prix').click()
  await page.getByLabel('Prix, ligne 1').fill('300')
  await sound(page, 'livraison')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('Livraison enregistrée')).toBeVisible()
  await page.getByRole('link', { name: 'Boutique' }).click()
  await expect(page.getByLabel('Nom de la boutique')).toHaveValue(shop)
  await sound(page, 'fiche')
  await page.getByRole('link', { name: 'Accueil' }).click()
  await expect(page.getByText('Nous vérifions votre compte')).toBeVisible()
  await sound(page, 'accueil')

  // L'équipe regarde la pièce, puis valide
  const team = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage()
  await openTeam(team, 'verification')
  await team.getByRole('link', { name: /Comptes à valider/ }).last().click()
  const card = team.getByRole('listitem').filter({ has: team.getByRole('heading', { name: shop }) })
  await expect(card.getByRole('button', { name: 'Valider' })).toBeDisabled()
  await card.getByRole('button', { name: 'Voir la pièce' }).click()
  await expect(card.getByRole('img', { name: /Pièce de/ })).toBeVisible()
  await team.screenshot({ path: `test-results/equipe-comptes-${test.info().project.name}.png` })
  await card.getByRole('button', { name: 'Valider' }).click()
  await expect(card).toBeHidden()
  await page.reload()
  await expect(page.getByText('Votre compte est validé.')).toBeVisible()
})

test('l’équipe tient le catalogue et les villes', async ({ page, isMobile }) => {
  test.skip(isMobile, 'Le back-office sert surtout sur ordinateur')
  const name = `Fêtes ${newPhone().slice(-5)}`
  await openTeam(page, 'admin', '/catalogue')
  await page.getByLabel('Nouvelle catégorie').fill(name)
  await page.getByRole('button', { name: 'Ajouter', exact: true }).click()
  await expect(page.getByRole('button', { name: `Masquer ${name}` })).toBeVisible()
  await page.getByRole('button', { name: 'Changer Abobo' }).click()
  await page.getByLabel('Choix, un par ligne').fill('Gari\nPoisson frit + 350')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('dialog')).toBeHidden()
  await page.screenshot({ path: 'test-results/equipe-catalogue.png' })
  await page.getByRole('link', { name: 'Villes et livraison' }).click()
  await page.getByLabel('Prix, ligne 1').fill('550')
  await page.getByRole('button', { name: 'Enregistrer les prix' }).click()
  await expect(page.getByText('Prix enregistrés')).toBeVisible()
  await expect(page.getByLabel('Prix, ligne 1')).toHaveValue('550')
  await expect(page.getByRole('listitem').filter({ hasText: 'Aéroport de Cadjèhoun' }).or(page.getByRole('listitem').filter({ hasText: 'Carrefour Godomey' }))).toBeVisible()
  await page.screenshot({ path: 'test-results/equipe-villes.png' })
  await page.getByRole('link', { name: 'Boutiques' }).click()
  await expect(page.getByRole('search')).toBeVisible()
  await page.getByLabel('Nom ou numéro').fill('introuvable')
  await page.getByRole('button', { name: 'Chercher' }).click()
  await expect(page.getByText('Aucune boutique trouvée')).toBeVisible()
})
