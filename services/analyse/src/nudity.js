/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:34
 * @ Description: Estime la nudité d'une image avec le modèle libre de nsfwjs (MIT), fourni dans le paquet : rien n'est téléchargé.
 */

import * as tf from '@tensorflow/tfjs'
import { load } from 'nsfwjs'
import sharp from 'sharp'

const SIDE = 224
let model

/** Charge le modèle une fois, au démarrage. */
export async function prepare() {
  tf.enableProdMode()
  model ??= await load('MobileNetV2')
}

/**
 * @param {Buffer} image
 * @returns {Promise<number>} 0 (rien) à 100 (certain)
 */
export async function nudity(image) {
  await prepare()
  const pixels = await sharp(image).resize(SIDE, SIDE, { fit: 'fill' }).removeAlpha().toColourspace('srgb').raw().toBuffer()
  const tensor = tf.tensor3d(new Uint8Array(pixels), [SIDE, SIDE, 3], 'int32')
  try {
    const scores = Object.fromEntries((await model.classify(tensor)).map(({ className, probability }) => [className, probability]))
    // « Sexy » compte à moitié : une épaule n'est pas une nudité
    return Math.round(100 * Math.min(1, (scores.Porn ?? 0) + (scores.Hentai ?? 0) + (scores.Sexy ?? 0) / 2))
  } finally {
    tensor.dispose()
  }
}
