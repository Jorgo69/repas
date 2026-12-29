/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:01
 * @ Description: Vérifie qu'une modification ne propose que des choix au même prix.
 */
import { describe, expect, it } from 'vitest'
import { samePrices } from './trust'

const option = (id: string, extra_price = 0, sold_out = false) => ({ id, name: id, extra_price, sold_out })
const group = (id: string, options: ReturnType<typeof option>[]) => ({ id, name: id, max_choices: 2, options })

describe('choix au même prix', () => {
  it('écarte ce qui est plus cher ou épuisé, et garde le choix déjà payé', () => {
    const groups = [group('protéine', [option('poisson', 0, true), option('œuf'), option('poulet', 500), option('foie', 0, true)])]
    expect(samePrices(groups, ['poisson'])[0]?.options.map((one) => one.id)).toEqual(['poisson', 'œuf'])
  })
  it('ne propose rien sans autre choix, ni pour un groupe à plusieurs choix cochés', () => {
    const groups = [group('piment', [option('oui')]), group('sauces', [option('tomate'), option('arachide')])]
    expect(samePrices(groups, ['oui', 'tomate', 'arachide'])).toEqual([])
  })
})
