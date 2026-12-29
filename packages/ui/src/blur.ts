/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Repère une photo floue sur le téléphone, avant l'envoi. C'est un conseil, jamais un blocage.
 */

const WIDTH = 480
/** Sous ce contraste entre points voisins, un texte de pièce d'identité ne se lit plus. */
const SHARP_ENOUGH = 40

/** Écart moyen entre chaque point et ses voisins : faible quand les contours sont mous. */
export function sharpness(gray: ArrayLike<number>, width: number, height: number): number {
  let sum = 0
  let squares = 0
  let count = 0
  for (let y = 1; y < height - 1; y++) {
    for (let x = 1; x < width - 1; x++) {
      const i = y * width + x
      const edge = 4 * gray[i]! - gray[i - 1]! - gray[i + 1]! - gray[i - width]! - gray[i + width]!
      sum += edge
      squares += edge * edge
      count++
    }
  }
  return count ? squares / count - (sum / count) ** 2 : 0
}

/** Vrai si la photo semble floue. Une image illisible ici n'est pas jugée. */
export async function isBlurry(file: Blob): Promise<boolean> {
  try {
    const image = await createImageBitmap(file)
    const height = Math.round((image.height * WIDTH) / image.width)
    const canvas = Object.assign(document.createElement('canvas'), { width: WIDTH, height })
    const pen = canvas.getContext('2d')!
    pen.drawImage(image, 0, 0, WIDTH, height)
    const { data } = pen.getImageData(0, 0, WIDTH, height)
    const gray = new Float32Array(WIDTH * height)
    for (let i = 0; i < gray.length; i++) gray[i] = 0.3 * data[i * 4]! + 0.59 * data[i * 4 + 1]! + 0.11 * data[i * 4 + 2]!
    return sharpness(gray, WIDTH, height) < SHARP_ENOUGH
  } catch {
    return false
  }
}
