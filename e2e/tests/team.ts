/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:27
 * @ Description: Outils des parcours de l'équipe : se connecter au back-office avec un membre d'essai.
 */

import { expect, type Page } from '@playwright/test'
import { authenticator } from 'otplib'

const ADMIN = process.env.ADMIN_URL ?? 'http://localhost:3001'
const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'

/** Ouvre le back-office avec un rôle. */
export async function openTeam(page: Page, role: string, path = '/'): Promise<void> {
  await page.goto(ADMIN + path)
  await page.getByLabel('Email').fill(`${role}@wadu.test`)
  await page.getByLabel('Mot de passe').fill('essai-wadu-local')
  await page.getByRole('button', { name: 'Continuer' }).click()
  // Un code ne sert qu'une fois : si un autre test l'a pris, on attend le suivant
  for (let attempt = 0; attempt < 3; attempt++) {
    await page.getByLabel("Code de l'application").fill(authenticator.generate(SECRET))
    const inside = page.getByRole('navigation', { name: 'Menu' })
    await expect(inside.or(page.getByRole('alert'))).toBeVisible()
    if (await inside.isVisible()) return
    await page.waitForTimeout((authenticator.timeRemaining() + 1) * 1000)
  }
  throw new Error('Connexion impossible')
}
