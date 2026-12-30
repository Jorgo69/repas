/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:23
 * @ Description: Cuisiner puis livrer : la vendeuse prépare, le livreur trouve un client avec GPS et un autre sans, malgré une coupure.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 14:08
 */

import AxeBuilder from '@axe-core/playwright'
import { expect, test, type APIRequestContext, type Page } from '@playwright/test'
import { newPhone, send, signIn } from './person.ts'

test.setTimeout(120_000)

/** Aucun défaut d'accessibilité, rien ne dépasse, et une image pour relire. */
async function sound(page: Page, name: string): Promise<void> {
  // Le titre arrive avec le contenu : avant, la page charge encore
  await page.locator('h1').first().waitFor({ state: 'attached' })
  await page.waitForTimeout(400)
  const { violations } = await new AxeBuilder({ page }).analyze()
  expect(violations.map((one) => `${one.id} : ${one.nodes[0]?.html}`), name).toEqual([])
  expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth), `${name} dépasse`).toBeLessThanOrEqual(0)
  await page.screenshot({ path: `test-results/livraison-${name}-${test.info().project.name}.png`, fullPage: true })
}

/** Commande déjà payée ; rend son lien et son code. */
async function paid(request: APIRequestContext, slug: string, name: string, more: object): Promise<{ token: string; code: string }> {
  const sale = await (await send(request, 'GET', `/sales/${slug}`)).json()
  const dish = sale.dishes[0]
  const option_ids = [dish.option_groups[0].options[1].id]
  const made = await send(request, 'POST', '/orders', { data: { sale_slug: slug, slot_id: sale.slots[0].id, items: [{ sale_dish_id: dish.id, quantity: 2, option_ids }], customer: { name, phone: newPhone() }, accept_terms: true, ...more } })
  expect(made.ok(), await made.text()).toBe(true)
  const token = (await made.json()).tracking_token
  const { url } = await (await send(request, 'POST', `/tracking/${token}/payments`)).json()
  await send(request, 'POST', `/simulated-payments/${url.split('/').pop()}`, { data: { result: 'approved' } })
  await send(request, 'POST', `/tracking/${token}/payment-check`)
  return { token, code: (await (await send(request, 'GET', `/tracking/${token}`)).json()).handover_code }
}

test('cuisine, confie et livre, malgré une coupure', async ({ page, request, browser, isMobile }) => {
  // Une vendeuse par écran : les deux essais tournent ensemble
  const number = isMobile ? 3 : 4
  const slug = `essai-${number}`
  const { landmarks } = { landmarks: (await (await send(request, 'GET', '/landmarks?q=calavi')).json()).data }
  const near = await paid(request, slug, 'Koffi', { mode: 'delivery', place: { description: 'Portail vert, face à l’école', latitude: 6.37, longitude: 2.41 } })
  const far = await paid(request, slug, 'Rachelle', { mode: 'delivery', place: { description: 'Derrière le marché, maison bleue', landmark_id: landmarks[0].id } })
  const pickup = await paid(request, slug, 'Sèna', { mode: 'pickup' })

  await signIn(page.request, `016100000${number}`)
  await page.goto('/ma-boutique/ventes')
  await page.getByRole('main').getByRole('listitem').first().getByRole('link').click()
  await page.getByRole('link', { name: 'Voir les commandes' }).click()
  await expect(page.getByRole('heading', { name: /^6 / })).toBeVisible()
  await sound(page, 'cuisine')
  await page.getByRole('button', { name: 'Je commence à cuisiner' }).click()
  await expect(page.getByRole('button', { name: 'Je commence à cuisiner' })).toBeHidden()
  await page.getByRole('link', { name: 'Imprimer les étiquettes' }).click()
  await expect(page.getByRole('listitem').filter({ hasText: 'Sèna' })).toBeVisible()
  await sound(page, 'etiquettes')
  await page.getByRole('link', { name: 'Retour' }).click()

  // Retrait sur place : mauvais code, puis le bon
  await page.getByText(/^Remettre \(3\)/).filter({ visible: true }).click()
  await sound(page, 'remettre')
  await page.getByText('Sèna').locator('xpath=ancestor::*[.//button][1]').getByRole('button', { name: 'Remettre' }).click()
  await page.getByLabel('Code du client').fill(pickup.code === '1111' ? '2222' : '1111')
  await expect(page.getByText('Code incorrect.')).toBeVisible()
  await sound(page, 'code')
  await page.getByLabel('Code du client').fill(pickup.code)
  await expect(page.getByRole('dialog')).toBeHidden()

  // Un lien pour le livreur
  await page.getByRole('button', { name: 'Organiser la livraison' }).click()
  await page.getByLabel('Son nom').fill('Rodrigue')
  await sound(page, 'confier')
  await page.getByRole('button', { name: 'Faire son lien' }).click()
  const share = page.getByRole('link', { name: 'Envoyer le lien' })
  const link = decodeURIComponent((await share.getAttribute('href'))!).match(/\/livraisons\/\S+/)![0]

  const context = await browser.newContext({ ...test.info().project.use })
  const courier = await context.newPage()
  await courier.goto(link)
  await expect(courier.getByRole('heading', { name: '0 sur 2 livrées' })).toBeVisible()
  const cards = courier.getByRole('button', { name: 'Je pars' })
  await expect(cards).toHaveCount(2)
  // Le plus proche d'abord ; l'autre est « approximatif », avec son repère
  await expect(courier.getByText('lieu approximatif')).toHaveCount(1)
  await expect(courier.getByRole('link', { name: 'Itinéraire' }).first()).toHaveAttribute('href', /destination=6\.37,2\.41/)
  await sound(courier, 'livreur')
  await courier.getByRole('button', { name: 'Demander sa position' }).click()
  await expect(courier.getByText('Message envoyé à Rachelle')).toBeVisible()
  await cards.first().click()
  await expect(courier.getByRole('button', { name: 'Remettre le plat' })).toBeVisible()

  // Coupure : la remise attend, et la page se rouvre sans réseau
  await courier.waitForTimeout(1500)
  await context.setOffline(true)
  await courier.getByRole('button', { name: 'Remettre le plat' }).click()
  await courier.getByLabel('Code du client').fill(near.code)
  await expect(courier.getByRole('heading', { name: '1 sur 2 livrées' })).toBeVisible()
  await courier.reload()
  await expect(courier.getByRole('heading', { name: '1 sur 2 livrées' })).toBeVisible()
  await expect(courier.getByText('Derrière le marché, maison bleue')).toBeVisible()
  await expect(courier.getByText(/Pas de réseau/)).toBeVisible()
  await sound(courier, 'sans-reseau')
  expect((await (await send(request, 'GET', `/tracking/${near.token}`)).json()).status).toBe('on_the_way')
  await context.setOffline(false)
  await expect.poll(async () => (await (await send(request, 'GET', `/tracking/${near.token}`)).json()).status, { timeout: 25_000 }).toBe('delivered')

  // Le client sans GPS donne sa position depuis son suivi
  await context.grantPermissions(['geolocation'])
  await context.setGeolocation({ latitude: 6.45, longitude: 2.35 })
  const customer = await context.newPage()
  await customer.goto(`/suivi/${far.token}`)
  await customer.getByRole('button', { name: 'Je suis ici' }).click()
  await expect(customer.getByText('Le livreur voit votre position')).toBeVisible()
  await customer.getByRole('button', { name: 'Demander à être appelé' }).click()
  await expect(customer.getByText(/Elle vous appelle/)).toBeVisible()
  await courier.reload()
  await expect(courier.getByRole('link', { name: 'Itinéraire' })).toHaveAttribute('href', /destination=6\.45,2\.35/)
  await courier.getByRole('button', { name: 'Je pars' }).click()
  await courier.getByRole('button', { name: 'Remettre le plat' }).click()
  await courier.getByLabel('Code du client').fill(far.code)
  await expect(courier.getByText('Tout est livré')).toBeVisible()
  await expect(courier.getByText('Derrière le marché')).toBeHidden()
  await expect(courier.getByText(/Pas de réseau/)).toBeHidden()
  await sound(courier, 'fini')
})
