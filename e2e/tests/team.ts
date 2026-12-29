/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:27
 * @ Description: Outils des parcours de l'équipe : se connecter au back-office avec un membre d'essai.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

import { existsSync, mkdirSync, readFileSync } from 'node:fs'
import { expect, type Page } from '@playwright/test'
import { authenticator } from 'otplib'

const ADMIN = process.env.ADMIN_URL ?? 'http://localhost:3001'
const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'

/** Remet la session d'un test précédent. Rend faux si elle n'existe pas ou ne vaut plus rien. */
async function reuse(page: Page, file: string, path: string): Promise<boolean> {
  if (!existsSync(file)) return false
  const { cookies, origins } = JSON.parse(readFileSync(file, 'utf8')) as Awaited<ReturnType<ReturnType<Page['context']>['storageState']>>
  await page.context().addCookies(cookies)
  await page.context().addInitScript((stored) => {
    for (const { origin, localStorage: items } of stored) if (origin === location.origin) for (const { name, value } of items) localStorage.setItem(name, value)
  }, origins)
  await page.goto(ADMIN + path)
  const inside = page.getByRole('navigation', { name: 'Menu' })
  await expect(inside.or(page.getByLabel('Mot de passe'))).toBeVisible()
  return inside.isVisible()
}

/** Ouvre le back-office avec un rôle. La session est gardée : chaque code ne sert qu'une fois, en attendre un nouveau est long. */
export async function openTeam(page: Page, role: string, path = '/'): Promise<void> {
  const file = `.sessions/${role}.json`
  if (await reuse(page, file, path)) return
  await page.goto(ADMIN + path)
  await page.getByLabel('Email').fill(`${role}@wadu.test`)
  await page.getByLabel('Mot de passe').fill('essai-wadu-local')
  await page.getByRole('button', { name: 'Continuer' }).click()
  // Un code ne sert qu'une fois : si un autre test l'a pris, on attend le suivant
  for (let attempt = 0; attempt < 3; attempt++) {
    await page.getByLabel("Code de l'application").fill(authenticator.generate(SECRET))
    const inside = page.getByRole('navigation', { name: 'Menu' })
    await expect(inside.or(page.getByRole('alert'))).toBeVisible()
    if (await inside.isVisible()) {
      mkdirSync('.sessions', { recursive: true })
      await page.context().storageState({ path: file })
      return
    }
    await page.waitForTimeout((authenticator.timeRemaining() + 1) * 1000)
  }
  throw new Error('Connexion impossible')
}
