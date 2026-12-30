/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 08:58
 * @ Description: Le panier : deux vendeuses, un compteur toujours visible, tout se change, rien ne se perd.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 09:49
 */
import { expect, test, type Page } from '@playwright/test'

/** Le lien « Panier » visible : en haut sur ordinateur, en bas sur téléphone. */
const cart = (page: Page) => page.getByRole('link', { name: /^Panier/ }).filter({ visible: true })

test('réunit les plats de deux vendeuses et les garde', async ({ page, context, isMobile }) => {
  await page.goto('/vente/essai-1', { waitUntil: 'networkidle' })
  await page.getByRole('button', { name: 'Choisir Jus de bissap' }).click()
  await page.getByRole('button', { name: 'Plus : Combien ?' }).click()
  await page.getByRole('button', { name: /^Ajouter,/ }).click()
  await expect(cart(page)).toHaveText(/2/)
  await expect(page.getByText('2 dans le panier')).toBeVisible()
  // Ordinateur : le panier est à côté des plats et se change sur place
  const side = page.getByRole('complementary', { name: 'Votre panier ici' })
  if (isMobile) await expect(side).toBeHidden()
  else {
    await side.getByRole('button', { name: 'Plus : Quantité de Jus de bissap' }).click()
    await expect(side.getByRole('link', { name: /^Commander, 900/ })).toBeVisible()
    await side.getByRole('button', { name: 'Moins : Quantité de Jus de bissap' }).click()
  }
  await page.goto('/vente/essai-2', { waitUntil: 'networkidle' })
  await page.getByRole('button', { name: 'Choisir Jus d’ananas' }).click()
  await page.getByRole('button', { name: /^Ajouter,/ }).click()
  await expect(cart(page)).toHaveText(/3/)

  // La notification mène au panier
  await page.getByRole('button', { name: 'Voir', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Mon panier' })).toBeVisible()
  const afi = page.getByRole('region', { name: 'Chez Afi' })
  const benedicte = page.getByRole('region', { name: 'Maman Bénédicte' })
  await expect(afi.getByRole('link', { name: /^Commander, 600/ })).toBeVisible()
  await expect(benedicte.getByRole('link', { name: /^Commander, 500/ })).toBeVisible()
  await expect(page.getByText(/chacune se commande et se paie à part/)).toBeVisible()
  await page.screenshot({ path: `test-results/panier-${test.info().project.name}.png`, fullPage: true })

  // Tout se change, et un plat enlevé par erreur revient
  await afi.getByRole('button', { name: 'Plus : Quantité de Jus de bissap' }).click()
  await expect(afi.getByRole('link', { name: /^Commander, 900/ })).toBeVisible()
  await benedicte.getByRole('button', { name: 'Enlever Jus d’ananas' }).click()
  await expect(benedicte).toBeHidden()
  await expect(cart(page)).toHaveText(/3/)
  await page.getByRole('button', { name: 'Annuler' }).click()
  await expect(benedicte).toBeVisible()
  await expect(cart(page)).toHaveText(/4/)

  // Rien ne se perd au rechargement, et un autre onglet suit
  await page.reload()
  await expect(cart(page)).toHaveText(/4/)
  const other = await context.newPage()
  await other.goto('/panier')
  await other.getByRole('button', { name: 'Enlever Jus d’ananas' }).click()
  await expect(cart(page)).toHaveText(/3/)

  await afi.getByRole('link', { name: /^Commander/ }).click()
  await expect(page.getByRole('heading', { name: 'Ma commande' })).toBeVisible()
})

test('oublie un panier dont la vente n’existe plus', async ({ page }) => {
  await page.goto('/')
  await page.evaluate(() => localStorage.setItem('panier:disparue', JSON.stringify([{ sale_dish_id: 'x', quantity: 2, option_ids: [] }])))
  await page.goto('/panier')
  await expect(page.getByText('Votre panier est vide')).toBeVisible()
  await expect(cart(page)).not.toHaveText(/2/)
})
