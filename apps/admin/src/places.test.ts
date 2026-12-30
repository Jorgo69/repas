/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 15:49
 * @ Description: Positions copiées d'une carte : lues, écrites, ouvertes.
 */

import { expect, it } from 'vitest'
import { mapLink, readPosition, writePosition } from './places'

it('lit une position, et refuse le reste', () => {
  expect(readPosition(' 6.3733, 2.4106 ')).toEqual({ latitude: 6.3733, longitude: 2.4106 })
  expect([readPosition(''), readPosition('6.3733'), readPosition('Dantokpa')]).toEqual([null, null, null])
  expect([writePosition({ latitude: 6.37, longitude: 2.41 }), writePosition({ latitude: null, longitude: null })]).toEqual(['6.37, 2.41', ''])
})

it('ouvre la carte sur le lieu, ou le cherche', () => {
  expect(mapLink({ name: 'Zogbo', latitude: 6.39, longitude: 2.39 })).toContain('mlat=6.39&mlon=2.39')
  expect(mapLink({ name: 'Marché & port', latitude: null, longitude: null }, 'Cotonou')).toContain('query=March%C3%A9%20%26%20port%20Cotonou')
})
