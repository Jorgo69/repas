/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:22
 * @ Description: Fidélité jouée en entier : suivre, arrêter, attendre un plat, commande reçue en privé, recommander.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 15:08
 */
import AxeBuilder from '@axe-core/playwright'
import { expect, test, type APIRequestContext, type Page } from '@playwright/test'
import { newPhone, send, signIn } from './person.ts'

test.setTimeout(150_000)
const MAIL = process.env.MAIL_URL ?? 'http://localhost:57025'

/** Aucun défaut d'accessibilité, rien ne dépasse, et une image pour relire. */
async function sound(page: Page, name: string): Promise<void> {
  // Le titre arrive avec le contenu : avant, la page charge encore
  await page.locator('h1').first().waitFor({ state: 'attached' })
  await page.waitForTimeout(400)
  const { violations } = await new AxeBuilder({ page }).analyze()
  expect(violations.map((one) => `${one.id} : ${one.nodes[0]?.html}`), name).toEqual([])
  expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth), `${name} dépasse`).toBeLessThanOrEqual(0)
  await page.screenshot({ path: `test-results/fidelite-${name}-${test.info().project.name}.png`, fullPage: true })
}

/** Lien d'un email entier : l'aperçu coupe les longues adresses. */
async function mailLink(request: APIRequestContext, to: string, wanted: RegExp, patience = 12_000): Promise<string> {
  for (const end = Date.now() + patience; Date.now() < end;) {
    const { messages } = await (await request.get(`${MAIL}/api/v1/search?query=${encodeURIComponent(`to:"${to}"`)}`)).json() as { messages: { ID: string }[] }
    for (const { ID } of messages) {
      const found = ((await (await request.get(`${MAIL}/api/v1/message/${ID}`)).json()) as { Text: string }).Text.match(wanted)
      if (found) return found[0]
    }
    await new Promise((resolve) => setTimeout(resolve, 300))
  }
  throw new Error(`Aucun lien pour ${to}`)
}

test('suit une vendeuse, puis arrête', async ({ page, request, isMobile }) => {
  const email = `suivre-${Date.now()}-${isMobile ? 't' : 'o'}@example.test`
  const sale = await (await send(request, 'GET', `/sales/essai-${isMobile ? 1 : 2}`)).json()
  await page.goto(`/boutique/${sale.shop.slug}`)
  await page.getByRole('button', { name: 'Suivre cette vendeuse' }).click()
  await page.getByLabel('Votre email').fill(email)
  await sound(page, 'suivre')
  await page.getByRole('dialog').getByRole('button', { name: 'Suivre', exact: true }).click()
  await expect(page.getByText(/^Ouvrez l’email/)).toBeVisible()
  const link = await mailLink(request, email, /http\S+\/abonnement\/confirmer\/\S+/)
  await page.goto(new URL(link).pathname)
  await expect(page.getByText(/^C’est fait. Vous recevrez/)).toBeVisible()
  await sound(page, 'confirme')
  await page.goto('/abonnement/arreter/faux.lien')
  await expect(page.getByRole('button', { name: 'Réessayer' })).toBeVisible()
  await sound(page, 'lien-faux')
})

test('commande reçue en privé, payée par le client, puis recommandée', async ({ page, browser, isMobile }) => {
  const number = isMobile ? 1 : 2
  const email = `prive-${Date.now()}-${number}@example.test`
  const shop = await (await browser.newContext({ ...test.info().project.use })).newPage()
  await signIn(shop.request, `016100000${number}`)
  const sale = (await (await send(shop.request, 'GET', '/my-shop/sales')).json()).data.find((one: { status: string }) => one.status === 'open')
  await shop.goto(`/ma-boutique/ventes/${sale.id}`)
  await shop.getByRole('link', { name: 'Saisir une commande reçue en privé' }).click()
  // Trop tôt : rien ne part, et tout ce qui manque est dit
  await shop.getByRole('button', { name: 'Envoyer le lien pour payer' }).click()
  await expect(shop.getByRole('alert').filter({ hasText: /^Il manque : un plat, .*son nom, son numéro\.$/ })).toBeVisible()
  await expect(shop.getByText('Ajoutez un plat.')).toBeInViewport()
  await shop.getByRole('button', { name: /^Ajouter / }).first().click()
  const dialog = shop.getByRole('dialog')
  await dialog.locator('input[type=radio], input[type=checkbox]').first().check()
  await dialog.getByRole('button', { name: /^Ajouter,/ }).click()
  await shop.getByRole('radiogroup', { name: 'Jour' }).getByRole('radio').first().check()
  const pickup = shop.getByText('Il vient', { exact: true })
  if (await pickup.count()) await pickup.click()
  await shop.getByLabel('Son nom').fill('Maman Lola')
  await shop.getByLabel('Son numéro').fill(newPhone())
  await shop.getByLabel(/^Son email/).fill(email)
  await sound(shop, 'saisir')
  await shop.getByRole('button', { name: 'Envoyer le lien pour payer' }).click()
  await expect(shop.getByText(new RegExp(`Lien envoyé par email à ${email}`))).toBeVisible()
  await sound(shop, 'saisie')

  // Le client vérifie, accepte, puis paie
  const link = await mailLink(page.request, email, /http\S+\/suivi\/\S+/)
  await page.goto(new URL(link).pathname)
  await expect(page.getByText(/a noté cette commande pour vous/)).toBeVisible()
  await expect(page.getByRole('button', { name: 'Payer maintenant' })).toBeDisabled()
  await page.getByLabel('J’accepte les conditions').check()
  await sound(page, 'a-payer')
  await page.getByRole('button', { name: 'Payer maintenant' }).click()
  await page.waitForURL(/paiement-simule/)
  await page.getByRole('button', { name: /accept|payer|réussi/i }).first().click()
  await expect(page.getByText('Votre code de remise')).toBeVisible()

  // Reçue : la même chose se recommande en un clic
  const { orders } = await (await send(shop.request, 'GET', `/my-shop/sales/${sale.id}/orders`)).json()
  const mine = orders.find((one: { name: string; status: string }) => one.name === 'Maman Lola' && one.status === 'paid')
  const code = await page.locator('.font-mono').innerText()
  expect((await send(shop.request, 'POST', `/my-shop/orders/${mine.id}/handover`, { data: { code } })).ok()).toBe(true)
  await page.reload()
  await sound(page, 'recommander')
  await page.getByRole('button', { name: 'Recommander la même chose' }).click()
  await expect(page).toHaveURL(/\/commander$/)
  await expect(page.getByText('Votre panier est vide')).toBeHidden()
  await expect(page.getByRole('list', { name: 'Mes plats' }).getByText(sale.dishes[0].name)).toBeVisible()
})

test('attend un plat épuisé, prévenu dès qu’il revient', async ({ page, request, isMobile }) => {
  const slug = `essai-${isMobile ? 3 : 4}`
  const email = `attente-${Date.now()}-${isMobile ? 't' : 'o'}@example.test`
  const sale = await (await send(request, 'GET', `/sales/${slug}`)).json()
  // Une seule commande prend tout ce qui reste
  const dish = sale.dishes.filter((one: { left: number; max_per_customer: number | null }) => one.left > 0 && !one.max_per_customer).at(-1)
  const all = await send(request, 'POST', '/orders', { data: { sale_slug: slug, slot_id: sale.slots[0].id, mode: 'pickup', accept_terms: true, customer: { name: 'Koffi', phone: newPhone() }, items: [{ sale_dish_id: dish.id, quantity: dish.left, option_ids: dish.option_groups.flatMap((group: { min_choices: number; options: { id: string }[] }) => group.options.slice(0, group.min_choices).map((one) => one.id)) }] } })
  expect(all.ok(), await all.text()).toBe(true)
  await page.goto(`/vente/${slug}`)
  await page.getByRole('button', { name: `Prévenez-moi pour ${dish.name}` }).click()
  await page.getByLabel('Votre email').fill(email)
  await sound(page, 'prevenez-moi')
  await page.getByRole('dialog').getByRole('button', { name: 'Prévenez-moi' }).click()
  await expect(page.getByText(/^C’est noté/)).toBeVisible()
  await send(request, 'POST', `/tracking/${(await all.json()).tracking_token}/cancel`)
  // L'horloge passe chaque minute
  expect(await mailLink(request, email, new RegExp(`http\\S+/vente/${slug}`), 90_000)).toContain(slug)
})
