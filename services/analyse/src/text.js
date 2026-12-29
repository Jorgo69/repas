/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:50
 * @ Description: Lit le texte posé sur une photo avec les modèles libres de PaddleOCR (Apache 2.0), fournis dans le paquet.
 */
//   Tesseract, essayé d'abord, ne lisait aucun numéro sur un fond chargé : il est fait pour des pages.

import { randomUUID } from 'node:crypto'
import { rm, writeFile } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import Ocr from '@gutenye/ocr-node'

/** En dessous, le modèle devine plus qu'il ne lit. */
const SURE = 0.8
let reader

/** Charge les modèles une fois. Sans réserve de mémoire : un peu plus lent, bien plus léger. */
export async function prepareReader() {
  reader ??= await Ocr.create({ onnxOptions: { intraOpNumThreads: 2, interOpNumThreads: 1, enableCpuMemArena: false, enableMemPattern: false } })
}

/**
 * Trie les lignes lues : sûres d'un côté, toutes de l'autre.
 * @param {{ text: string, mean: number }[]} lines
 */
export function sortLines(lines) {
  return { text: lines.filter(({ mean }) => mean >= SURE).map(({ text }) => text).join('\n'), doubtful: lines.map(({ text }) => text).join('\n') }
}

/**
 * @param {Buffer} image PNG
 * @returns {Promise<{ text: string, doubtful: string }>}
 */
export async function readText(image) {
  await prepareReader()
  // Le lecteur demande un fichier : effacé aussitôt
  const path = join(tmpdir(), `${randomUUID()}.png`)
  await writeFile(path, image)
  try {
    return sortLines((await reader.detect(path)).texts)
  } finally {
    await rm(path, { force: true })
  }
}
