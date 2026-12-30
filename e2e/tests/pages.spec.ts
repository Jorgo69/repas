/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:49
 * @ Description: Chaque page, claire et sombre : lisible par un lecteur d'écran, sans débordement ni erreur cachée.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 08:43
 */
import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { send, signIn } from './person.ts'
import { openTeam } from './team.ts'

const OPEN = ['/', '/vendre', '/connexion', '/panier', '/conditions-client', '/conditions-vendeur', '/vente/essai-2', '/vente/essai-2/commander', '/vente/inconnue', '/page-inconnue']
const PERSONAL = ['/compte', '/mes-commandes', '/ma-boutique', '/ma-boutique/avis', '/ma-boutique/fiche', '/ma-boutique/gains', '/ma-boutique/livraison', '/ma-boutique/plats', '/ma-boutique/plats/nouveau', '/ma-boutique/problemes', '/ma-boutique/ventes', '/ma-boutique/ventes/nouvelle']
const TEAM = ['/', '/comptes', '/boutiques', '/commandes', '/reclamations', '/aide', '/remboursements', '/retraits', '/paiements', '/caisse', '/a-verifier', '/catalogue', '/villes', '/mots', '/reglages', '/equipe', '/journal', '/technique']

/** Passe les pages une à une et rend tout ce qui cloche, pour tout corriger d'un coup. */
async function inspect(page: Page, paths: string[], base = ''): Promise<string[]> {
  const problems: string[] = []
  let current = ''
  page.on('pageerror', (error) => problems.push(`${current} erreur : ${error.message}`))
  // Une réponse 404 est normale sur une page inconnue ; un blocage de sécurité ne l'est jamais
  page.on('console', (message) => { if (/Content Security Policy|Hydration/i.test(message.text())) problems.push(`${current} console : ${message.text().slice(0, 200)}`) })
  for (current of paths) {
    await page.goto(base + current, { waitUntil: 'networkidle' })
    const extra = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)
    if (extra > 0) problems.push(`${current} déborde de ${extra} px`)
    for (const theme of ['light', 'dark']) {
      await page.evaluate((value) => (document.documentElement.dataset.theme = value), theme)
      const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze()
      problems.push(...violations.map((v) => `${current} ${theme} ${v.id} : ${v.nodes.slice(0, 3).map((n) => n.target).join(' ; ')}`))
    }
  }
  return problems
}

test.describe.configure({ timeout: 180_000 })

test('pages publiques', async ({ page }) => {
  expect(await inspect(page, OPEN)).toEqual([])
})

test('compte et boutique', async ({ page }, info) => {
  // Une vendeuse par écran : deux codes demandés ensemble pour le même numéro s'annulent
  await signIn(page.request, info.project.name === 'telephone' ? '0161000002' : '0161000003')
  const { data: sales } = await (await send(page.request, 'GET', '/my-shop/sales')).json() as { data: { id: string }[] }
  const { data: dishes } = await (await send(page.request, 'GET', '/my-shop/dishes')).json() as { data: { id: string }[] }
  const sale = `/ma-boutique/ventes/${sales[0]!.id}`
  expect(await inspect(page, [...PERSONAL, `/ma-boutique/plats/${dishes[0]!.id}`, sale, `${sale}/commandes`, `${sale}/saisir`, `${sale}/etiquettes`])).toEqual([])
})

test('back-office', async ({ page }) => {
  await openTeam(page, 'admin')
  expect(await inspect(page, TEAM, process.env.ADMIN_URL ?? 'http://localhost:3001')).toEqual([])
})
