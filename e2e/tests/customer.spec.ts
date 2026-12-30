/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:11
 * @ Description: Parcours du client : composer, commander sans compte, payer (essai), suivre, retrouver ses commandes.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 16:11
 */

import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { loginCode, newPhone } from './person.ts'
import { openTeam } from './team.ts'

test.setTimeout(120_000)

/** Aucun défaut d'accessibilité, rien ne dépasse, et une image pour relire. */
async function sound(page: Page, name: string): Promise<void> {
  // Le titre arrive avec le contenu : avant, la page charge encore
  await page.locator('h1').first().waitFor({ state: 'attached' })
  await page.waitForTimeout(400)
  const { violations } = await new AxeBuilder({ page }).analyze()
  expect(violations.map((one) => `${one.id} : ${one.nodes[0]?.html}`), name).toEqual([])
  expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth), `${name} dépasse`).toBeLessThanOrEqual(0)
  await page.screenshot({ path: `test-results/client-${name}-${test.info().project.name}.png`, fullPage: true })
}

test('compose, commande sans compte, paie et suit', async ({ page, request, browser }) => {
  const phone = newPhone()
  await page.goto('/vente/essai-1')
  await page.getByRole('button', { name: 'Choisir Atassi' }).click()
  // Le choix oublié est montré, rien ne part au panier
  const dialog = page.getByRole('dialog')
  await expect(dialog.getByText('Obligatoire', { exact: true })).toBeVisible()
  await dialog.getByRole('button', { name: 'Choisissez : Protéine' }).click()
  await expect(page.getByRole('alert')).toHaveText('Choisissez-en 1')
  await expect(dialog.getByRole('radio').first()).toBeFocused()
  await page.getByRole('radio', { name: /Poulet/ }).check()
  await page.getByRole('checkbox', { name: /Avocat/ }).check()
  await expect(dialog.getByText('Choisi', { exact: true })).toBeVisible()
  await expect(page.getByRole('button', { name: /^Ajouter, 1.700/ })).toBeVisible()
  await sound(page, 'composer')
  await page.getByRole('button', { name: /^Ajouter/ }).click()
  await expect(page.getByRole('link', { name: /^Commander, 1.700/ })).toBeVisible()
  // Le panier survit à un rechargement
  await page.reload()
  await page.getByRole('link', { name: /^Commander/ }).click()

  await expect(page.getByRole('heading', { name: 'Ma commande' })).toBeVisible()
  await page.getByRole('radiogroup', { name: 'Jour' }).getByRole('radio').first().check()
  // Sans lieu, le total dit qu'il n'est pas complet
  await expect(page.getByText('Total sans livraison')).toBeVisible()
  await page.getByLabel('Où livrer ?').fill('Portail vert, après la pharmacie')
  // Les plus connus sans rien écrire, puis une faute de frappe, puis un lieu que nous n'avons pas
  await page.getByLabel(/repère connu/).click()
  await expect(page.getByRole('list', { name: 'Les plus connus' }).getByRole('button')).toHaveCount(6)
  await sound(page, 'reperes-connus')
  await page.getByLabel(/repère connu/).fill('marché fifado')
  await expect(page.getByRole('list', { name: 'Vouliez-vous dire ?' }).getByRole('button', { name: 'Fifadji' })).toBeVisible()
  const noted = page.waitForResponse((answer) => answer.url().includes('/landmark-misses'))
  await page.getByLabel(/repère connu/).fill('Pharmacie Les Archanges')
  await expect(page.getByText(/n’est pas encore dans notre liste/)).toBeVisible()
  await expect(page.getByRole('button', { name: 'Utiliser ma position' })).toBeVisible()
  await sound(page, 'repere-inconnu')
  // L'équipe est prévenue du lieu qui manque
  expect(await (await noted).json()).toEqual({ noted: true })
  await page.getByLabel(/repère connu/).fill('calavi')
  await page.getByRole('button', { name: 'Marché de Calavi' }).click()
  await expect(page.getByText(/Livraison : /)).toBeVisible()
  await expect(page.getByText('Total sans livraison')).toBeHidden()
  await page.getByLabel('Votre nom').fill('Koffi')
  await page.getByLabel('Votre numéro').fill(phone)
  await page.getByLabel('J’accepte les conditions').check()
  await sound(page, 'commander')
  await page.getByRole('button', { name: /^Payer/ }).click()

  // Paiement refusé, puis réussi sur le même lien
  await page.getByRole('button', { name: 'Paiement refusé' }).click()
  await expect(page.getByRole('heading', { name: 'À payer' })).toBeVisible()
  await expect(page.getByText(/gardés encore/)).toBeVisible()
  await sound(page, 'a-payer')
  await page.getByRole('button', { name: 'Payer maintenant' }).click()
  await page.getByRole('button', { name: 'Paiement réussi' }).click()
  await expect(page.getByRole('heading', { name: 'Payée' })).toBeVisible()
  await expect(page.getByText('Votre code de remise')).toBeVisible()
  await sound(page, 'suivi')
  const reference = (await page.getByText(/WD-\d{4}-\d+/).first().textContent())!.match(/WD-[\d-]+/)![0]

  // Lien perdu : son numéro suffit
  await page.goto('/mes-commandes')
  await page.getByLabel('Votre numéro').fill(phone)
  await page.getByRole('button', { name: 'Recevoir mon code' }).click()
  await expect(page.getByRole('heading', { name: 'Votre code' })).toBeVisible()
  await page.getByLabel('Code reçu').fill(await loginCode(request, phone))
  await expect(page.getByRole('link', { name: new RegExp(reference) })).toBeVisible()
  await sound(page, 'mes-commandes')

  // L'équipe la retrouve
  const team = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage()
  await openTeam(team, 'support', '/commandes')
  await team.getByLabel(/Référence/).fill(reference)
  await team.getByRole('button', { name: 'Chercher' }).click()
  await team.getByRole('button', { name: reference }).click()
  await expect(team.getByRole('dialog').getByText(/reçu/)).toBeVisible()
  await team.screenshot({ path: `test-results/equipe-commande-${test.info().project.name}.png` })
})

test('vient chercher, avec un maximum par personne', async ({ page }) => {
  await page.goto('/vente/essai-2')
  await page.getByRole('button', { name: 'Choisir Pâte noire aux légumes' }).click()
  await page.getByRole('radio', { name: /Œuf/ }).check()
  await page.getByRole('button', { name: /^Plus :/ }).click()
  await expect(page.getByText('2 au plus par personne.')).toBeVisible()
  await page.getByRole('button', { name: /^Ajouter,/ }).click()
  await page.getByRole('link', { name: /^Commander/ }).click()
  await page.getByText('Je viens chercher').click()
  await expect(page.getByText('L’adresse s’affiche après le paiement.')).toBeVisible()
  await expect(page.getByText('Ajouté au panier')).toBeHidden({ timeout: 1000 })
  // Sauter le jour ou quitter un champ vide : c'est dit tout de suite, sans attendre « Payer »
  await expect(page.getByText('Choisissez un jour.')).toBeHidden()
  await page.getByLabel('Votre nom').focus()
  await expect(page.getByText('Choisissez un jour.')).toBeVisible()
  await expect(page.getByText('Donnez votre nom.')).toBeHidden()
  await page.getByLabel('Votre email').fill('afi@')
  await expect(page.getByText('Donnez votre nom.')).toBeVisible()
  await page.getByLabel('Votre email').blur()
  await expect(page.getByText(/^Cet email n’est pas complet/)).toBeVisible()
  await page.getByLabel('Votre email').fill('')
  // Appuyer trop tôt : le bouton reste « Payer », la page montre tout ce qui manque et va au premier
  const pay = page.getByRole('button', { name: /^Payer \d/ })
  const alert = page.getByRole('alert').filter({ hasText: 'Il manque' })
  await pay.click()
  await expect(alert).toHaveText('Il manque : le jour, votre nom, votre numéro, les conditions.')
  await expect(alert).toBeInViewport()
  await expect(page.getByText('Choisissez un jour.')).toBeInViewport()
  const day = page.getByRole('radiogroup', { name: 'Jour' }).getByRole('radio').first()
  await expect(day).toBeFocused()
  await sound(page, 'ce-qui-manque')
  await day.check()
  // Ce qui est rempli quitte l'alerte tout de suite
  await expect(alert).toHaveText('Il manque : votre nom, votre numéro, les conditions.')
  await pay.click()
  await expect(page.getByLabel('Votre nom')).toBeFocused()
  await page.getByLabel('Votre nom').fill('Koffi')
  await page.getByLabel('Votre numéro').fill(newPhone())
  await pay.click()
  await expect(page.getByLabel('J’accepte les conditions')).toBeFocused()
  await page.getByLabel('J’accepte les conditions').check()
  await expect(alert).toBeHidden()
  await expect(page.getByRole('button', { name: /^Payer \d/ })).toBeVisible()
  await sound(page, 'retrait')
})
