/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:22
 * @ Description: Total à cuisiner et itinéraire.
 */

import { expect, it } from 'vitest'
import { directions, toCook } from './cooking'

it('additionne par plat, par choix et par mélange', () => {
  const orders = [
    { items: [{ name: 'Atassi', quantity: 2, options: ['Poisson', 'Avocat'] }, { name: 'Jus', quantity: 1, options: [] }] },
    { items: [{ name: 'Atassi', quantity: 3, options: ['Poisson'] }] },
  ]
  expect(toCook(orders)).toEqual([
    { name: 'Atassi', quantity: 5, options: [{ name: 'Poisson', quantity: 5 }, { name: 'Avocat', quantity: 2 }], mixes: [{ text: 'Poisson', quantity: 3 }, { text: 'Poisson, Avocat', quantity: 2 }] },
    { name: 'Jus', quantity: 1, options: [], mixes: [{ text: 'Sans choix', quantity: 1 }] },
  ])
  expect(toCook([])).toEqual([])
})

it('ouvre l’itinéraire seulement avec une position', () => {
  expect(directions({ latitude: 6.36, longitude: 2.41 })).toContain('destination=6.36,2.41')
  expect(directions({ latitude: null, longitude: null })).toBeNull()
  expect(directions(null)).toBeNull()
})
