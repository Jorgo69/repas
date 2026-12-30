/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:51
 * @ Description: Compresse les pages rendues : trois à quatre fois moins de données à payer pour le visiteur.
 */
import { promisify } from 'node:util'
import { brotliCompress, constants, gzip } from 'node:zlib'

const [br, gz] = [promisify(brotliCompress), promisify(gzip)]

export default defineNitroPlugin((nitro) => {
  nitro.hooks.hook('render:response', async (response, { event }) => {
    const accepted = getRequestHeader(event, 'accept-encoding') ?? ''
    const encoding = /\bbr\b/.test(accepted) ? 'br' : /\bgzip\b/.test(accepted) ? 'gzip' : null
    // La page d'erreur est relue comme du texte avant de partir : compressée, elle arriverait illisible
    if (event.path.startsWith('/__nuxt_error') || !encoding || typeof response.body !== 'string') return
    // Niveau 4 : presque aussi petit que le maximum, sans faire attendre la page
    response.body = encoding === 'br' ? await br(response.body, { params: { [constants.BROTLI_PARAM_QUALITY]: 4 } }) : await gz(response.body)
    response.headers = { ...response.headers, 'content-encoding': encoding, vary: 'Accept-Encoding' }
  })
})
