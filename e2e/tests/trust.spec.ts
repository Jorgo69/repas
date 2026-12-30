/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:03
 * @ Description: Imprévus joués en entier : annuler, se plaindre, trancher, noter, changer de date, demander de l'aide.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 14:30
 */
import AxeBuilder from '@axe-core/playwright'
import { expect, test, type APIRequestContext, type Page } from '@playwright/test'
import { draw } from './drawing.ts'
import { newPhone, send, signIn } from './person.ts'
import { openTeam } from './team.ts'

test.setTimeout(180_000)

/** Aucun défaut d'accessibilité, rien ne dépasse, et une image pour relire. */
async function sound(page: Page, name: string): Promise<void> {
  // Le titre arrive avec le contenu : avant, la page charge encore
  await page.locator('h1').first().waitFor({ state: 'attached' })
  await page.waitForTimeout(400)
  const { violations } = await new AxeBuilder({ page }).analyze()
  expect(violations.map((one) => `${one.id} : ${one.nodes[0]?.html}`), name).toEqual([])
  expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth), `${name} dépasse`).toBeLessThanOrEqual(0)
  await page.screenshot({ path: `test-results/imprevu-${name}-${test.info().project.name}.png`, fullPage: true })
}

/** Commande payée, prise au premier jour ouvert ; rend son suivi. */
async function paid(request: APIRequestContext, slug: string): Promise<{ token: string; order: { reference: string; handover_code: string } }> {
  const sale = await (await send(request, 'GET', `/sales/${slug}`)).json()
  const dish = sale.dishes[0]
  const made = await send(request, 'POST', '/orders', { data: { sale_slug: slug, slot_id: sale.slots[0].id, items: [{ sale_dish_id: dish.id, quantity: 1, option_ids: [dish.option_groups[0].options[0].id] }], customer: { name: 'Koffi', phone: newPhone() }, accept_terms: true, mode: 'pickup' } })
  expect(made.ok(), await made.text()).toBe(true)
  const token = (await made.json()).tracking_token
  const { url } = await (await send(request, 'POST', `/tracking/${token}/payments`)).json()
  await send(request, 'POST', `/simulated-payments/${url.split('/').pop()}`, { data: { result: 'approved' } })
  await send(request, 'POST', `/tracking/${token}/payment-check`)
  return { token, order: await (await send(request, 'GET', `/tracking/${token}`)).json() }
}

/** Numéro de la commande et de sa vente, vus par la vendeuse. */
async function find(shop: Page, reference: string): Promise<{ id: string; sale: string }> {
  for (const sale of (await (await send(shop.request, 'GET', '/my-shop/sales')).json()).data) {
    const { orders } = await (await send(shop.request, 'GET', `/my-shop/sales/${sale.id}/orders`)).json()
    const row = orders.find((one: { reference: string }) => one.reference === reference)
    if (row) return { id: row.id, sale: sale.id }
  }
  throw new Error('Commande introuvable')
}

test('annule, se plaint, note, puis change de date', async ({ page, request, browser, isMobile }) => {
  const number = isMobile ? 3 : 4
  const slug = `essai-${number}`
  const shop = await (await browser.newContext({ ...test.info().project.use })).newPage()
  await signIn(shop.request, `016100000${number}`)

  // Le client annule à temps : la somme rendue se lit avant
  const first = await paid(request, slug)
  await page.goto(`/suivi/${first.token}`)
  await sound(page, 'suivi')
  await page.getByRole('button', { name: 'Annuler ma commande' }).click()
  await expect(page.getByText(/Nous vous rendons/)).toBeVisible()
  await sound(page, 'annuler')
  await page.getByRole('dialog').getByRole('button', { name: 'Annuler ma commande' }).click()
  await expect(page.getByRole('dialog')).toBeHidden()
  await expect(page.getByText('Annulée').first()).toBeVisible()
  await sound(page, 'annulee')

  // Remis, puis il manque quelque chose
  const second = await paid(request, slug)
  const { id } = await find(shop, second.order.reference)
  expect((await send(shop.request, 'POST', `/my-shop/orders/${id}/handover`, { data: { code: second.order.handover_code } })).ok()).toBe(true)
  await page.goto(`/suivi/${second.token}`)
  await page.getByRole('button', { name: 'J’ai un problème' }).click()
  await page.getByLabel('Il manque quelque chose').check()
  await page.getByLabel('Expliquez').fill(`Pas de poisson, ${second.order.reference}`)
  await page.locator('input[type=file]').first().setInputFiles({ name: 'plat.jpg', mimeType: 'image/jpeg', buffer: await draw(page, number, 'PLAT') })
  await page.getByLabel('Une partie de mon argent').check()
  await page.getByLabel('Combien ?').fill('500')
  await sound(page, 'probleme')
  await page.getByRole('dialog').getByRole('button', { name: 'Envoyer' }).click()
  await expect(page.getByText('La vendeuse va répondre.')).toBeVisible()

  await shop.goto('/ma-boutique')
  await shop.getByRole('link', { name: /Problèmes signalés/ }).click()
  await expect(shop.getByText(second.order.reference).first()).toBeVisible()
  await sound(shop, 'vendeuse-problemes')
  await shop.getByRole('button', { name: 'Pas d’accord' }).first().click()
  await shop.getByLabel('Que s’est-il passé ?').fill('Le poisson était dessous')
  await shop.getByRole('button', { name: 'Envoyer' }).click()
  await expect(shop.getByText('Notre équipe décide').first()).toBeVisible()

  const team = await (await browser.newContext({ ...test.info().project.use })).newPage()
  await openTeam(team, 'support', '/reclamations')
  await sound(team, 'reclamations')
  await team.getByRole('button', { name: second.order.reference }).click()
  await team.getByLabel('Raison, lue par les deux').fill('La photo le montre.')
  await sound(team, 'decision')
  await team.getByRole('button', { name: 'Décider' }).click()
  await expect(team.getByRole('dialog')).toBeHidden()

  await page.reload()
  await expect(page.getByText(/Accepté : 500/)).toBeVisible()
  await page.locator('label').filter({ hasText: '4 sur 5' }).click()
  await page.getByLabel('Un mot pour les autres').fill('Bon goût')
  await sound(page, 'avis')
  await page.getByRole('button', { name: 'Publier mon avis' }).click()
  await expect(page.getByText('Votre avis : 4 sur 5')).toBeVisible()
  await sound(page, 'fin')

  await shop.goto('/ma-boutique/avis')
  await shop.getByRole('button', { name: 'Répondre à Koffi' }).first().click()
  await shop.getByLabel('Votre réponse').fill('Merci Koffi')
  await shop.getByRole('button', { name: 'Publier' }).click()
  await expect(shop.getByText('Votre réponse : Merci Koffi').first()).toBeVisible()
  await sound(shop, 'vendeuse-avis')
  const { shop: { slug: address } } = await (await send(request, 'GET', `/sales/${slug}`)).json()
  await page.goto(`/boutique/${address}`)
  await expect(page.getByText('Réponse : Merci Koffi').first()).toBeVisible()
  await sound(page, 'boutique')
  await page.getByRole('button', { name: /^Signaler l’avis de/ }).first().click()
  await page.getByLabel('C’est faux ou trompeur').check()
  await sound(page, 'signaler')
  await page.getByRole('dialog').getByRole('button', { name: 'Envoyer' }).click()
  await expect(page.getByRole('dialog')).toBeHidden()

  // Nouvelle date : rien ne bouge sans l'accord du client
  const third = await paid(request, slug)
  const { sale } = await find(shop, third.order.reference)
  await shop.goto(`/ma-boutique/ventes/${sale}`)
  await shop.getByRole('button', { name: 'Annuler cette vente' }).click()
  await expect(shop.getByText(/à rembourser/)).toBeVisible()
  await sound(shop, 'annuler-vente')
  await shop.keyboard.press('Escape')
  await shop.getByRole('button', { name: 'Changer une date de remise' }).click()
  await shop.getByLabel('Nouveau jour').fill(new Date(Date.now() + 9 * 86_400_000).toISOString().slice(0, 10))
  await shop.getByLabel('Raison, lue par vos clients').fill('Panne de gaz')
  await sound(shop, 'nouvelle-date')
  await shop.getByRole('button', { name: 'Demander à mes clients' }).click()
  await expect(shop.getByRole('dialog')).toBeHidden()
  await page.goto(`/suivi/${third.token}`)
  await expect(page.getByText('La vendeuse propose une autre date')).toBeVisible()
  await sound(page, 'reponse-date')
  await page.getByRole('button', { name: 'Cette date me va' }).click()
  await expect(page.getByText('La vendeuse propose une autre date')).toBeHidden()
  await expect(page.getByText('Payée').first()).toBeVisible()
})

test('demande de l’aide et reçoit une réponse', async ({ page, browser, isMobile }) => {
  const contact = `aide-${isMobile ? 'tel' : 'ordi'}-${Date.now()}@example.test`
  await page.goto('/')
  await page.getByRole('button', { name: 'Besoin d’aide' }).click()
  await page.getByLabel('Votre question').fill('Comment vendre ici ?')
  await page.getByRole('button', { name: 'Par email' }).click()
  await page.getByLabel('Votre email').fill(contact)
  await sound(page, 'aide')
  await page.getByRole('button', { name: 'Envoyer' }).click()
  await expect(page.getByText(/^Message reçu/)).toBeVisible()

  const team = await (await browser.newContext({ ...test.info().project.use })).newPage()
  await openTeam(team, 'support', '/aide')
  await sound(team, 'equipe-aide')
  await team.getByRole('button', { name: `Répondre à ${contact}` }).click()
  await team.getByLabel(/^Réponse, envoyée à/).fill('Touchez « Vendre », puis suivez les étapes.')
  await team.getByRole('button', { name: 'Envoyer' }).click()
  await expect(team.getByRole('dialog')).toBeHidden()
  // Suspendre montre d'abord ce que cela touche
  await openTeam(team, 'admin', '/boutiques')
  await team.getByRole('table').getByRole('button').first().click()
  await team.getByRole('button', { name: 'Suspendre' }).click()
  await expect(team.getByText(/vente\(s\) ouverte\(s\)/)).toBeVisible()
  await sound(team, 'suspendre')
  await openTeam(team, 'support', '/commandes?reste=1')
  await expect(team.getByLabel('Payées, jamais remises')).toBeChecked()
  await sound(team, 'commandes-restantes')
})
