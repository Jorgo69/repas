/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 08:55
 * @ Description: L'accueil : clair partout, un jour à la fois, liste courte, et chaque bouton fait ce qu'il dit.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */
import AxeBuilder from '@axe-core/playwright'
import { expect, test } from '@playwright/test'

test.use({ colorScheme: 'dark', geolocation: { latitude: 6.3703, longitude: 2.3912 }, permissions: ['geolocation'] })

test('montre les plats d’un jour, puis la suite à la demande', async ({ page }) => {
  await page.goto('/', { waitUntil: 'networkidle' })
  // Clair même sur un téléphone réglé en sombre
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'light')
  const days = page.getByRole('group', { name: 'Jour de livraison' }).getByRole('button')
  const dishes = page.getByRole('region', { name: 'Quel jour voulez-vous manger ?' }).getByRole('listitem')
  await expect(days.first()).toHaveAttribute('aria-pressed', 'true')
  await expect(dishes).toHaveCount(8)
  await expect(dishes.first()).toContainText('Commandez avant')
  await page.screenshot({ path: `test-results/accueil-${test.info().project.name}.png` })

  await page.getByRole('button', { name: 'Voir plus de plats' }).click()
  await expect.poll(() => dishes.count()).toBeGreaterThan(8)

  // Un autre jour : liste courte à nouveau, et l'adresse le retient
  const names = await dishes.allInnerTexts()
  await days.nth(1).click()
  await expect(days.nth(1)).toHaveAttribute('aria-pressed', 'true')
  await expect(dishes).toHaveCount(8)
  expect(await dishes.allInnerTexts()).not.toEqual(names.slice(0, 8))
  await expect(page).toHaveURL(/jour=/)
  await page.reload({ waitUntil: 'networkidle' })
  await expect(days.nth(1)).toHaveAttribute('aria-pressed', 'true')
})

test('cherche, filtre par ville et trie par distance', async ({ page }) => {
  await page.goto('/', { waitUntil: 'networkidle' })
  const dishes = page.getByRole('region', { name: 'Quel jour voulez-vous manger ?' }).getByRole('listitem')
  await page.getByRole('searchbox', { name: 'Chercher un plat ou une vendeuse' }).fill('igname')
  await page.getByRole('button', { name: 'Chercher', exact: true }).click()
  await expect(page).toHaveURL(/q=igname/)
  await expect.poll(async () => (await dishes.allInnerTexts()).every((text) => /igname/i.test(text))).toBe(true)

  await page.getByRole('button', { name: 'Près de moi' }).click()
  await expect(dishes.first()).toContainText(/à [\d,]+ km/)
  // La position ne se retrouve jamais dans l'adresse
  expect(page.url()).not.toContain('6.37')
  await page.getByRole('button', { name: 'Ne plus trier par distance' }).click()
  await expect(dishes.first()).toContainText('Cotonou')

  // La ville est retenue, même sur une autre page puis au retour
  await page.getByRole('button', { name: /^Ville/ }).click()
  const sheet = page.getByRole('dialog', { name: 'Où êtes-vous ?' })
  await expect(sheet).toBeVisible()
  expect((await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze()).violations).toEqual([])
  await sheet.getByRole('radio', { name: 'Cotonou' }).click()
  await expect(page).toHaveURL(/ville=/)
  await page.goto('/vendre')
  await expect(page.getByRole('button', { name: 'Ville : Cotonou' })).toBeVisible()
  await page.goto('/', { waitUntil: 'networkidle' })
  await expect(page.getByRole('button', { name: 'Ville : Cotonou' })).toBeVisible()

  // La carte mène à la vente, et ouvre déjà ce plat
  await dishes.first().getByRole('link').click()
  await expect(page).toHaveURL(/\/vente\//)
  await expect(page.getByRole('dialog')).toBeVisible()
  await expect(page).not.toHaveURL(/plat=/)
  await page.getByRole('button', { name: 'Fermer' }).click()
  await expect(page.getByRole('button', { name: /^Choisir/ }).first()).toBeVisible()
})

test('montre les catégories, ce qui ferme bientôt et les vendeuses bien notées', async ({ page }) => {
  await page.goto('/', { waitUntil: 'networkidle' })
  const dishes = page.getByRole('region', { name: 'Quel jour voulez-vous manger ?' }).getByRole('listitem')
  const kinds = page.getByRole('group', { name: 'Catégories' })
  await expect(kinds.getByRole('button', { name: 'Tout' })).toHaveAttribute('aria-pressed', 'true')
  await kinds.getByRole('button', { name: 'Boissons' }).click()
  await expect(page).toHaveURL(/categorie=/)
  await expect.poll(async () => (await dishes.allInnerTexts()).every((text) => /^\s*Jus/.test(text))).toBe(true)
  // Partagée ou rechargée, la page garde la catégorie
  await page.reload({ waitUntil: 'networkidle' })
  await expect(kinds.getByRole('button', { name: 'Boissons' })).toHaveAttribute('aria-pressed', 'true')
  await kinds.getByRole('button', { name: 'Tout' }).click()
  await expect(dishes).toHaveCount(8)

  await expect(page.getByRole('region', { name: 'Bientôt fermé' }).getByRole('listitem').first()).toContainText('Cuisine Sika')
  const sellers = page.getByRole('region', { name: 'Vendeuses bien notées' })
  await expect(sellers.getByRole('listitem')).toHaveCount(4)
  expect((await new AxeBuilder({ page }).analyze()).violations.map((one) => `${one.id} : ${one.nodes[0]?.html}`)).toEqual([])
  expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBeLessThanOrEqual(0)

  // La boutique mène aussi droit au plat
  await sellers.getByRole('link', { name: /Chez Afi/ }).click()
  await expect(page).toHaveURL(/\/boutique\/chez-afi/)
  await expect(page.getByRole('heading', { name: 'Avis' })).toBeVisible()
  expect((await new AxeBuilder({ page }).analyze()).violations.map((one) => `${one.id} : ${one.nodes[0]?.html}`)).toEqual([])
  await page.getByRole('link', { name: 'Choisir Aloko' }).click()
  await expect(page.getByRole('dialog', { name: 'Aloko' })).toBeVisible()
})

test('explique quand la position est refusée', async ({ page, context }) => {
  await context.clearPermissions()
  await page.goto('/', { waitUntil: 'networkidle' })
  await page.getByRole('button', { name: 'Près de moi' }).click()
  await expect(page.getByText(/^Position introuvable/)).toBeVisible()
})
