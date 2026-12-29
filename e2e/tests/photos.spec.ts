/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:44
 * @ Description: Photos avec la vraie analyse : numéro refusé, photo simple publiée, copie vérifiée par l'équipe.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

import { expect, test, type APIRequestContext } from '@playwright/test'
import { send, signIn } from './person.ts'
import { draw } from './drawing.ts'
import { openTeam } from './team.ts'

test.skip(({ isMobile }) => isMobile, 'Même parcours sur les deux tailles')
test.setTimeout(150_000)

/** Envoie une photo et attend la fin du contrôle. */
async function upload(request: APIRequestContext, buffer: Buffer): Promise<{ id: string; state: string; reason: string | null; preview: string }> {
  const answer = await send(request, 'POST', '/files', { multipart: { purpose: 'dish', file: { name: 'photo.jpg', mimeType: 'image/jpeg', buffer } } })
  expect(answer.status(), await answer.text()).toBe(201)
  const { id } = await answer.json()
  let file: { id: string; state: string; reason: string | null; preview: string }
  await expect.poll(async () => (file = await (await send(request, 'GET', `/files/${id}`)).json()).state, { timeout: 60_000, intervals: [500] }).not.toBe('checking')
  return file!
}

test('refuse un numéro, publie une photo, fait vérifier une copie', async ({ page, playwright }) => {
  const seed = 1 + Math.floor(Math.random() * 1e6)
  const first = await playwright.request.newContext()
  await signIn(first)
  const refused = await upload(first, await draw(page, seed, '01 97 11 22 33'))
  expect(refused).toMatchObject({ state: 'refused', preview: null })
  expect(refused.reason).toContain('numéro')

  const photo = await draw(page, seed + 1)
  const published = await upload(first, photo)
  expect(published.state).toBe('published')
  // La petite taille est publique et légère
  const small = await page.request.get(published.preview)
  expect(small.status()).toBe(200)
  expect((await small.body()).length).toBeLessThan(20_000)

  const second = await playwright.request.newContext()
  await signIn(second)
  const copy = await upload(second, photo)
  expect(copy.state).toBe('held')

  await openTeam(page, 'support', '/a-verifier')
  const card = page.getByRole('listitem').filter({ hasText: 'Photo déjà vue ailleurs' }).first()
  await expect(card.getByRole('img')).toHaveJSProperty('complete', true)
  expect(await card.getByRole('img').evaluate((image: HTMLImageElement) => image.naturalWidth)).toBeGreaterThan(300)
  await page.screenshot({ path: 'test-results/contenus.png' })
  await card.getByRole('button', { name: 'Retirer' }).click()
  await page.getByLabel('Raison').fill('Photo d’une autre vendeuse')
  await page.getByRole('dialog').getByRole('button', { name: 'Retirer' }).click()
  await expect(page.getByRole('dialog')).toBeHidden()
  expect(await (await send(second, 'GET', `/files/${copy.id}`)).json()).toMatchObject({ state: 'refused', reason: 'Photo d’une autre vendeuse' })
})

test('ajoute un mot interdit et l’essaie', async ({ page }) => {
  await openTeam(page, 'admin', '/mots')
  await page.getByLabel('Mot ou expression').fill('Médisance')
  await page.getByRole('button', { name: 'Ajouter' }).click()
  await expect(page.getByRole('cell', { name: 'medisance' }).first()).toBeVisible()
  await page.getByLabel('Texte').fill('Riz, appelez le 01 97 11 22 33')
  await page.getByRole('button', { name: 'Essayer' }).click()
  await expect(page.getByText('Refusé : contient un contact.')).toBeVisible()
})
