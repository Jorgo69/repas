/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:38
 * @ Description: L'argent sortant : la vendeuse demande, la finance prend, envoie, prouve, puis contrôle la caisse.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */
import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { draw } from './drawing.ts'
import { newPhone, send, signIn } from './person.ts'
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
  await page.screenshot({ path: `test-results/argent-${name}-${test.info().project.name}.png`, fullPage: true })
}

test('demande son argent, l’équipe l’envoie avec une preuve', async ({ page, request, browser, isMobile }) => {
  // Une boutique par écran : les deux essais tournent ensemble
  const number = isMobile ? 1 : 2
  const slug = `essai-${number}`
  const sale = await (await send(request, 'GET', `/sales/${slug}`)).json()
  const dish = sale.dishes[0]
  const made = await send(request, 'POST', '/orders', { data: { sale_slug: slug, slot_id: sale.slots[0].id, items: [{ sale_dish_id: dish.id, quantity: 2, option_ids: [dish.option_groups[0].options[1].id] }], customer: { name: 'Koffi', phone: newPhone() }, accept_terms: true, mode: 'pickup' } })
  expect(made.ok(), await made.text()).toBe(true)
  const token = (await made.json()).tracking_token
  const { url } = await (await send(request, 'POST', `/tracking/${token}/payments`)).json()
  await send(request, 'POST', `/simulated-payments/${url.split('/').pop()}`, { data: { result: 'approved' } })
  await send(request, 'POST', `/tracking/${token}/payment-check`)
  const order = await (await send(request, 'GET', `/tracking/${token}`)).json()

  await signIn(page.request, `016100000${number}`)
  await page.goto('/ma-boutique/gains')
  await expect(page.getByText('En attente')).toBeVisible()
  await sound(page, 'en-attente')
  // Remis au client : la somme devient disponible
  const sales = (await (await send(page.request, 'GET', '/my-shop/sales')).json()).data
  let id = ''
  for (const one of sales) {
    const list = await (await send(page.request, 'GET', `/my-shop/sales/${one.id}/orders`)).json()
    id ||= list.orders.find((row: { reference: string }) => row.reference === order.reference)?.id ?? ''
  }
  const given = await send(page.request, 'POST', `/my-shop/orders/${id}/handover`, { data: { code: order.handover_code } })
  expect(given.ok(), await given.text()).toBe(true)
  await page.reload()

  await page.getByRole('button', { name: 'Demander mon argent' }).click()
  await page.getByLabel('Montant').fill('500')
  await expect(page.getByText(/^Minimum/)).toBeVisible()
  await page.getByLabel('Montant').fill('2000')
  await expect(page.getByText('Vous recevrez')).toBeVisible()
  await sound(page, 'demande')
  await page.getByRole('button', { name: 'Confirmer' }).click()
  await expect(page.getByText(/^Vous recevrez 1.900/)).toBeVisible()
  await sound(page, 'demandee')

  const team = await (await browser.newContext({ ...test.info().project.use })).newPage()
  await openTeam(team, 'finance', '/retraits')
  // La boutique de l'autre écran attend peut-être aussi : on suit la sienne
  const name = (await (await send(page.request, 'GET', '/my-shop')).json()).name
  const row = team.getByRole('row').filter({ hasText: name }).first()
  await sound(team, 'retraits')
  await row.getByRole('button', { name: /^Je m’en occupe/ }).click()
  await row.getByRole('button', { name: 'C’est envoyé' }).click()
  await team.getByLabel('Référence de l’envoi').fill(`MP-${Date.now()}`)
  await team.getByLabel('Coût de l’envoi pour nous').fill('100')
  await team.locator('input[type=file]').setInputFiles({ name: 'recu.jpg', mimeType: 'image/jpeg', buffer: await draw(team, number, 'RECU') })
  await expect(team.getByRole('button', { name: 'Enregistrer' })).toBeEnabled()
  await sound(team, 'preuve')
  await team.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(team.getByRole('dialog')).toBeHidden()
  await expect(row.getByText('Versé')).toBeVisible()

  await page.reload()
  await expect(page.getByRole('link', { name: 'Voir la preuve' })).toBeVisible()
  await sound(page, 'versee')

  await openTeam(team, 'finance', '/caisse')
  await sound(team, 'caisse')
  await team.getByRole('button', { name: 'Contrôler la caisse' }).click()
  await team.getByLabel('Solde affiché chez FedaPay').fill('1')
  await team.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(team.getByText(/Il y a un écart de/)).toBeVisible()
  await team.getByLabel('Explication').fill('Essai : solde faux exprès')
  await sound(team, 'ecart')
  await team.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(team.getByRole('region', { name: 'Contrôles de caisse' }).getByText('Essai : solde faux exprès').first()).toBeVisible()
  for (const path of ['/remboursements', '/paiements']) {
    await openTeam(team, 'finance', path)
    await sound(team, path.slice(1))
  }
})
