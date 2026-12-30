/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:58
 * @ Description: Le parcours entier sur un petit écran : du compte de la vendeuse à son argent versé, uniquement par les écrans.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 14:08
 */
import { expect, test } from '@playwright/test'
import { draw } from './drawing.ts'
import { loginCode, newPhone } from './person.ts'
import { openTeam } from './team.ts'

test.setTimeout(240_000)

test('du compte de la vendeuse à son argent versé', async ({ page, request, browser, isMobile }) => {
  test.skip(!isMobile, 'Ce parcours juge le petit écran')
  const phone = newPhone()
  const shop = `Chez Rose ${phone.slice(-5)}`
  const seed = Number(phone.slice(-6)) + 3

  // Elle ouvre sa boutique
  await page.goto('/vendre')
  await page.getByRole('link', { name: 'Ouvrir ma boutique' }).click()
  await page.getByLabel('Votre numéro').fill(phone)
  await page.getByRole('button', { name: 'Recevoir mon code' }).click()
  await expect(page.getByRole('heading', { name: 'Votre code' })).toBeVisible()
  await page.getByLabel('Code reçu').fill(await loginCode(request, phone))
  await page.getByLabel('Nom de la boutique').fill(shop)
  await page.getByLabel('Ville').click()
  await page.getByRole('radio', { name: 'Cotonou' }).click()
  await page.getByLabel('Où cuisinez-vous ?').fill('Maison jaune, derrière l’école')
  await page.getByLabel('Repère connu').fill('etoile')
  await page.getByRole('button', { name: 'Place de l’Étoile Rouge' }).click()
  await page.getByRole('button', { name: 'Continuer' }).click()
  await page.getByLabel('Photo de votre pièce').setInputFiles({ name: 'cip.jpg', mimeType: 'image/jpeg', buffer: await draw(page, seed, 'REPUBLIQUE DU BENIN') })
  await page.getByLabel('Nom écrit sur la pièce').fill('Rose Dossou')
  await page.getByLabel('J’accepte les règles').check()
  await page.getByRole('button', { name: 'Envoyer ma pièce' }).click()
  await page.getByLabel('Numéro Mobile Money').fill(phone)
  await page.getByLabel('Nom du titulaire').fill('Rose Dossou')
  await page.getByRole('button', { name: 'Enregistrer ce numéro' }).click()

  // Son plat, avec sa photo, puis sa semaine
  await page.getByRole('button', { name: 'Atassi', exact: true }).click()
  await page.getByLabel('Votre prix').fill('2500')
  await page.getByLabel('Votre photo').setInputFiles({ name: 'atassi.jpg', mimeType: 'image/jpeg', buffer: await draw(page, seed + 7, '') })
  await expect(page.getByText('Changer la photo')).toBeVisible()
  await page.getByRole('button', { name: 'Ajouter ce plat' }).click()
  await expect(page).toHaveURL(/\/plats$/)
  await page.getByRole('link', { name: 'Ventes' }).click()
  await page.getByRole('link', { name: 'Nouvelle vente' }).click()
  await page.getByRole('checkbox', { name: /Atassi/ }).check()
  await page.getByRole('button', { name: 'Enregistrer ma semaine' }).click()
  await expect(page.getByText('Prête', { exact: true })).toBeVisible()

  // L'équipe valide son compte
  const team = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage()
  await openTeam(team, 'verification', '/comptes')
  const card = team.getByRole('listitem').filter({ has: team.getByRole('heading', { name: shop }) })
  await card.getByRole('button', { name: 'Voir la pièce' }).click()
  await card.getByRole('button', { name: 'Valider' }).click()
  await expect(card).toBeHidden()

  await page.reload()
  await page.getByRole('link', { name: /Atassi/ }).click()
  const open = page.getByRole('button', { name: 'Ouvrir maintenant' })
  await expect(open.or(page.getByRole('button', { name: 'Partager sur WhatsApp' }))).toBeVisible()
  if (await open.isVisible()) await open.click()
  await expect(page.getByRole('button', { name: 'Partager sur WhatsApp' })).toBeVisible()

  // Un client sans compte commande et paie
  const guest = await (await browser.newContext({ ...test.info().project.use })).newPage()
  await guest.goto(`/?q=${encodeURIComponent(shop)}`)
  await guest.getByRole('link', { name: /Atassi/ }).first().click()
  // Le plat touché s'ouvre tout seul
  await expect(guest.getByRole('dialog', { name: 'Atassi' })).toBeVisible()
  await guest.getByRole('radio').or(guest.getByRole('checkbox')).first().check()
  await guest.getByRole('button', { name: /^Ajouter/ }).click()
  await guest.getByRole('link', { name: /^Commander/ }).click()
  await guest.getByText('Je viens chercher').click()
  await guest.getByRole('radiogroup', { name: 'Jour' }).getByRole('radio').first().check()
  await guest.getByLabel('Votre nom').fill('Koffi')
  await guest.getByLabel('Votre numéro').fill(newPhone())
  await guest.getByLabel('J’accepte les conditions').check()
  await guest.getByRole('button', { name: /^Payer/ }).click()
  await guest.getByRole('button', { name: 'Paiement réussi' }).click()
  await expect(guest.getByRole('heading', { name: 'Payée' })).toBeVisible()
  const code = (await guest.getByText('Votre code de remise').locator('..').textContent())!.replace(/\s/g, '').match(/\d{4}/)![0]

  // Elle remet le plat contre le code, puis demande son argent
  await page.reload()
  await page.getByRole('link', { name: 'Voir les commandes' }).click()
  await page.getByText(/^Remettre \(1\)/).filter({ visible: true }).click()
  await page.getByRole('button', { name: 'Remettre', exact: true }).click()
  await page.getByLabel('Code du client').fill(code)
  await expect(page.getByRole('dialog')).toBeHidden()
  await page.getByRole('link', { name: 'Gains' }).click()
  await page.getByRole('button', { name: 'Demander mon argent' }).click()
  await page.getByLabel('Montant').fill('2000')
  await page.getByRole('button', { name: 'Confirmer' }).click()
  await expect(page.getByText(/^Vous recevrez 1.900/)).toBeVisible()

  // L'équipe envoie l'argent à la main, avec la preuve
  await openTeam(team, 'finance', '/retraits')
  const row = team.getByRole('row').filter({ hasText: shop })
  await row.getByRole('button', { name: /^Je m’en occupe/ }).click()
  await row.getByRole('button', { name: 'C’est envoyé' }).click()
  await team.getByLabel('Référence de l’envoi').fill(`MP-${phone}`)
  await team.getByLabel('Coût de l’envoi pour nous').fill('100')
  await team.locator('input[type=file]').setInputFiles({ name: 'recu.jpg', mimeType: 'image/jpeg', buffer: await draw(team, seed + 9, 'RECU') })
  await team.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(row.getByText('Versé')).toBeVisible()

  await page.reload()
  await expect(page.getByRole('link', { name: 'Voir la preuve' })).toBeVisible()
  await page.screenshot({ path: 'test-results/parcours-fin.png', fullPage: true })
})
