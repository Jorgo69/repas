/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:34
 * @ Description: Lit les QR codes d'une image avec zbar, lancé à part et arrêté s'il traîne.
 */

import { spawn } from 'node:child_process'

const TIMEOUT_MS = 15_000

/**
 * Lance un outil avec l'image en entrée et rend sa sortie.
 * @param {string} command
 * @param {string[]} args
 * @param {Buffer} image
 * @param {number[]} accepted codes de fin normaux
 * @returns {Promise<string>}
 */
function run(command, args, image, accepted = [0]) {
  return new Promise((resolve, reject) => {
    const child = spawn(command, args, { stdio: ['pipe', 'pipe', 'ignore'], timeout: TIMEOUT_MS, env: { ...process.env, OMP_THREAD_LIMIT: '1' } })
    const parts = []
    child.stdout.on('data', (part) => parts.push(part))
    child.on('error', reject)
    child.on('close', (code) => (accepted.includes(code) ? resolve(Buffer.concat(parts).toString('utf8')) : reject(new Error(`${command} : fin ${code}`))))
    // L'outil peut finir avant d'avoir tout lu : ce n'est pas une panne
    child.stdin.on('error', () => {})
    child.stdin.end(image)
  })
}

/** Contenu des QR codes. Les codes-barres des emballages sont ignorés. Fin 4 : rien trouvé. */
export async function readCodes(image) {
  const out = await run('zbarimg', ['--quiet', '--raw', '-Sdisable', '-Sqrcode.enable', '-'], image, [0, 4])
  return out.split('\n').map((line) => line.trim()).filter(Boolean)
}
