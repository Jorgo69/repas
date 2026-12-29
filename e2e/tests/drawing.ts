/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:14
 * @ Description: Dessine des photos d'essai dans le navigateur.
 */

import type { Page } from '@playwright/test'

/** Dessine une « photo » dans le navigateur, avec un texte ou non. */
export async function draw(page: Page, seed: number, text = ''): Promise<Buffer> {
  const url = await page.evaluate(([seed, text]) => {
    const canvas = Object.assign(document.createElement('canvas'), { width: 1200, height: 900 })
    const pen = canvas.getContext('2d')!
    let n = seed as number
    const next = () => (n = (n * 16807) % 2147483647) / 2147483647
    for (let i = 0; i < 40; i++) {
      pen.fillStyle = `hsl(${90 + next() * 50} 60% ${20 + next() * 60}%)`
      // Des rectangles : l’analyse prend des formes rondes pour un corps
      pen.fillRect(next() * 1100 - 100, next() * 800 - 100, 80 + next() * 300, 80 + next() * 300)
    }
    if (text) {
      pen.fillStyle = '#fff'; pen.fillRect(100, 380, 1000, 140)
      pen.fillStyle = '#111'; pen.font = 'bold 90px sans-serif'; pen.fillText(text as string, 160, 485)
    }
    return canvas.toDataURL('image/jpeg', 0.9)
  }, [seed, text] as const)
  return Buffer.from(url.split(',')[1]!, 'base64')
}
