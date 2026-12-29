/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:12
 * @ Description: Planche des composants : rien ne déborde, tout se touche, accessibilité et thèmes.
 */

import AxeBuilder from '@axe-core/playwright'
import { expect, test } from '@playwright/test'

test.beforeEach(async ({ page }) => {
  await page.goto('/design-system', { waitUntil: 'networkidle' })
})

test('ne déborde pas et garde des zones faciles à toucher', async ({ page }) => {
  expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0)
  // Une case à cocher compte avec toute sa ligne
  const small = await page.evaluate(() => [...document.querySelectorAll('button, a, label:has(input)')].filter((e) => e.getClientRects().length && e.getBoundingClientRect().height < 47.5).map((e) => e.textContent))
  expect(small).toEqual([])
})

for (const theme of ['light', 'dark']) {
  test(`respecte l'accessibilité, thème ${theme}`, async ({ page }) => {
    await page.evaluate((value) => (document.documentElement.dataset.theme = value), theme)
    const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze()
    expect(violations.map((v) => `${v.id} : ${v.nodes.map((n) => n.target).join(' ; ')}`)).toEqual([])
  })
}

test('garde le thème choisi après rechargement', async ({ page }) => {
  await page.getByRole('button', { name: 'Changer de thème' }).click()
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark')
  await page.reload()
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark')
})

test('ouvre une fenêtre au clavier et rend la place au bouton', async ({ page }) => {
  const trigger = page.getByRole('button', { name: 'Annuler la vente' })
  await trigger.focus()
  await page.keyboard.press('Enter')
  await expect(page.getByRole('dialog', { name: 'Annuler cette vente ?' })).toBeVisible()
  await page.keyboard.press('Escape')
  await expect(trigger).toBeFocused()
})

test('choisit une catégorie dans la feuille du bas', async ({ page }) => {
  await page.getByRole('button', { name: 'Catégorie' }).click()
  await page.getByRole('dialog').getByText('Pâtes de maïs').click()
  await expect(page.getByRole('dialog')).toBeHidden()
  await expect(page.getByText('Pâtes de maïs')).toBeVisible()
})
