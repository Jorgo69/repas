/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:27
 * @ Description: Back-office : connexion en deux temps, réglage daté, rôles.
 */

import { expect, test } from '@playwright/test'
import { openTeam } from './team.ts'

test.skip(({ isMobile }) => isMobile, 'Le back-office se teste sur ordinateur')
test.setTimeout(120_000)

test('change la commission et retrouve l’ancienne valeur', async ({ page }) => {
  await openTeam(page, 'admin', '/reglages')
  await expect(page.getByRole('heading', { name: 'Réglages' })).toBeVisible()
  await page.getByRole('button', { name: 'Changer : Commission sur les plats' }).click()
  await page.getByLabel('Nouvelle valeur').fill('8,5')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('alert').first()).toBeVisible()
  await page.getByLabel('Raison', { exact: true }).fill('Essai de lancement')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('dialog')).toBeHidden()
  await page.getByRole('button', { name: 'Changer : Commission sur les plats' }).click()
  await expect(page.getByRole('dialog')).toContainText('8,5 %')
  await expect(page.getByRole('dialog')).toContainText('Essai de lancement')
  await page.keyboard.press('Escape')
  await page.getByRole('link', { name: 'Journal' }).click()
  await expect(page.getByRole('cell', { name: 'setting.changed' }).first()).toBeVisible()
})

test('cache les réglages à la finance', async ({ page }) => {
  await openTeam(page, 'finance', '/reglages')
  await expect(page.getByRole('link', { name: 'À faire' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Réglages' })).toHaveCount(0)
})
