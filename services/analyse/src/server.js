/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:34
 * @ Description: Petit service interne : reçoit une image déjà nettoyée par l'API, rend ce qu'elle contient. Ne garde rien.
 */

import { createServer } from 'node:http'
import { fileURLToPath } from 'node:url'
import sharp from 'sharp'
import { nudity, prepare } from './nudity.js'
import { readCodes } from './qrcodes.js'
import { prepareReader, readText } from './text.js'

const MAX_BYTES = 8 * 1024 * 1024
/** Une image à la fois : le service reste léger, l'API attend dans sa file. */
let turn = Promise.resolve()

/** Lit le corps, avec une limite. */
async function body(request) {
  const parts = []
  let size = 0
  for await (const part of request) {
    size += part.length
    if (size > MAX_BYTES) throw Object.assign(new Error('trop lourd'), { status: 413 })
    parts.push(part)
  }
  return Buffer.concat(parts)
}

/**
 * Analyse une image.
 * @param {Buffer} image
 */
export async function analyse(image) {
  const page = await sharp(image, { limitInputPixels: 40_000_000 }).resize(1280, 1280, { fit: 'inside' }).png({ compressionLevel: 1 }).toBuffer()
  // L'une après l'autre : trois calculs ensemble doubleraient la mémoire
  const words = await readText(page)
  const codes = await readCodes(page)
  const score = await nudity(image)
  return { ...words, codes, nudity: score }
}

/** Répond à /health et /analyse. */
export const server = createServer(async (request, response) => {
  const send = (status, data) => response.writeHead(status, { 'Content-Type': 'application/json' }).end(JSON.stringify(data))
  if (request.url === '/health') return send(200, { ok: true })
  if (request.method !== 'POST' || request.url !== '/analyse') return send(404, {})
  try {
    const image = await body(request)
    const result = turn.then(() => analyse(image))
    turn = result.catch(() => {})
    return send(200, await result)
  } catch (error) {
    console.error(error.message)
    return send(error.status ?? 422, { error: 'image non analysée' })
  }
})

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  await Promise.all([prepare(), prepareReader()])
  server.listen(8090, () => console.log('Analyse prête'))
}
