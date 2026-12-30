/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 08:55
 * @ Description: L'accueil : clair partout, un jour à la fois, liste courte, et chaque bouton fait ce qu'il dit.
 */
import AxeBuilder from '@axe-core/playwright'
import { expect, test } from '@playwright/test'

test.use({ colorScheme: 'dark', geolocation: { latitude: 6.3703, longitude: 2.3912 }, permissions: ['geolocation'] })

test('montre les plats d’un jour, puis la suite à la demande', async ({ page }) => {
  await page.goto('/', { waitUntil: 'networkidle' })
  // Clair même sur un téléphone réglé en sombre
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'light')
  const days = page.getByRole('group', { name: 'Jour de livraison' }).getByRole('button')
  const dishes = page.getByRole('main').getByRole('listitem')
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
  const dishes = page.getByRole('main').getByRole('listitem')
  await page.getByLabel('Quel plat ?').fill('igname')
  await page.getByRole('button', { name: 'Chercher' }).click()
  await expect(page).toHaveURL(/q=igname/)
  await expect.poll(async () => (await dishes.allInnerTexts()).every((text) => /igname/i.test(text))).toBe(true)

  await page.getByRole('button', { name: 'Filtrer' }).click()
  const sheet = page.getByRole('dialog', { name: 'Filtrer les plats' })
  await expect(sheet).toBeVisible()
  expect((await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze()).violations).toEqual([])
  await page.screenshot({ path: `test-results/accueil-filtre-${test.info().project.name}.png` })
  await sheet.getByRole('button', { name: 'Près de moi' }).click()
  await expect(sheet.getByRole('button', { name: 'Ne plus trier par distance' })).toBeVisible()
  await sheet.getByRole('radio', { name: 'Cotonou' }).check()
  await sheet.getByRole('button', { name: 'Voir les plats' }).click()
  await expect(page).toHaveURL(/ville=/)
  await expect(page.getByRole('button', { name: 'Filtrer (2)' })).toBeVisible()
  await expect(dishes.first()).toContainText(/à [\d,]+ km/)
  // La position ne se retrouve jamais dans l'adresse
  expect(page.url()).not.toContain('6.37')

  // Le tri par distance s'annule
  await page.getByRole('button', { name: 'Filtrer (2)' }).click()
  await sheet.getByRole('button', { name: 'Ne plus trier par distance' }).click()
  await sheet.getByRole('button', { name: 'Voir les plats' }).click()
  await expect(dishes.first()).toContainText('Cotonou')

  // La carte mène à la vente
  await dishes.first().getByRole('link').click()
  await expect(page).toHaveURL(/\/vente\//)
  await expect(page.getByRole('button', { name: /^Choisir/ }).first()).toBeVisible()
})

test('explique quand la position est refusée', async ({ page, context }) => {
  await context.clearPermissions()
  await page.goto('/', { waitUntil: 'networkidle' })
  await page.getByRole('button', { name: 'Filtrer' }).click()
  await page.getByRole('button', { name: 'Près de moi' }).click()
  await expect(page.getByText('Position introuvable. Choisissez plutôt une ville.')).toBeVisible()
})
