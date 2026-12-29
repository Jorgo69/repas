/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Netteté : un damier est net, un dégradé est flou.
 */

import { describe, expect, it } from 'vitest'
import { sharpness } from './blur.ts'

describe('sharpness', () => {
  it('sépare des contours francs d’un dégradé', () => {
    const checks = Array.from({ length: 400 }, (_, i) => ((i % 20) + Math.floor(i / 20)) % 2 * 255)
    const slope = Array.from({ length: 400 }, (_, i) => (i % 20) * 12)
    expect(sharpness(checks, 20, 20)).toBeGreaterThan(1000)
    expect(sharpness(slope, 20, 20)).toBeLessThan(1)
    expect(sharpness([], 0, 0)).toBe(0)
  })
})
