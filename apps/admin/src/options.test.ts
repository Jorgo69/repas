/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:13
 * @ Description: Choix d'un plat modèle : texte et retour.
 */

import { describe, expect, it } from 'vitest'
import { readOptions, writeOptions } from './options'

describe('options', () => {
  it('relit ce qu’il a écrit', () => {
    const options = [{ name: 'Poisson frit', extra_price: 0 }, { name: 'Poulet', extra_price: 500 }]
    expect(writeOptions(options)).toBe('Poisson frit\nPoulet + 500')
    expect(readOptions(writeOptions(options))).toEqual(options)
  })
  it('accepte les lignes vides et les milliers espacés', () => {
    expect(readOptions('\n Agouti + 1 500 F \n\nRiz + sauce')).toEqual([{ name: 'Agouti', extra_price: 1500 }, { name: 'Riz + sauce', extra_price: 0 }])
  })
})
