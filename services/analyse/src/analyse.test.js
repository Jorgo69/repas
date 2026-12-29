/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:34
 * @ Description: Vraies images dessinées pour le test : numéro lisible, QR code, photo sans texte.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import sharp from 'sharp'
import { analyse } from './server.js'
import { sortLines } from './text.js'

/** Dessine un texte sur un fond de couleur, comme un visuel WhatsApp. */
const poster = (text) => sharp(Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600"><rect width="800" height="600" fill="#b5432a"/><text x="60" y="320" font-size="64" font-family="DejaVu Sans" fill="white">${text}</text></svg>`)).webp().toBuffer()

test('lit un numéro posé sur une photo chargée, même penché', async () => {
  const spots = Array.from({ length: 30 }, (_, i) => `<circle cx="${(i * 397) % 1200}" cy="${(i * 211) % 900}" r="${70 + (i * 53) % 160}" fill="hsl(${20 + i},60%,${20 + (i * 17) % 60}%)"/>`).join('')
  const image = await sharp(Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="900">${spots}<g transform="rotate(-8 600 450)"><rect x="150" y="380" width="900" height="130" fill="#fff"/><text x="190" y="475" font-size="80" font-family="DejaVu Sans" fill="#c00">01 97 11 22 33</text></g></svg>`)).webp().toBuffer()
  assert.match((await analyse(image)).text.replace(/\D/g, ''), /0197112233/)
})

test('lit un numéro sur un visuel uni', async () => {
  const { text } = await analyse(await poster('01 97 11 22 33'))
  assert.match(text.replace(/\D/g, ''), /0197112233/)
})

test('lit un QR code', async () => {
  const image = readFileSync(new URL('./qr.test.png', import.meta.url))
  assert.deepEqual((await analyse(image)).codes, ['https://wa.me/2290197112233'])
})

test('ne trouve rien sur une image simple', async () => {
  const result = await analyse(await sharp({ create: { width: 600, height: 400, channels: 3, background: '#d9a441' } }).png().toBuffer())
  assert.equal(result.text, '')
  assert.deepEqual(result.codes, [])
  assert.ok(result.nudity < 50, `nudité ${result.nudity}`)
})

test('sépare les lignes sûres des lignes devinées', () => {
  assert.deepEqual(sortLines([{ text: 'Riz', mean: 0.95 }, { text: '0197', mean: 0.4 }]), { text: 'Riz', doubtful: 'Riz\n0197' })
})
