/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:08
 * @ Description: Panier : prix, choix manquant, regroupement, frais.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */

import { expect, it } from 'vitest'
import { addItem, chosenOptions, countDishes, dishLink, missingGroup, parseBasket, paymentFee, unitPrice, type CartDish } from './cart'

const dish: CartDish = {
  id: 'd', name: 'Atassi', price: 2000, left: 5, max_per_customer: null,
  option_groups: [
    { id: 'g', name: 'Protéine', min_choices: 1, max_choices: 2, options: [{ id: 'a', name: 'Poisson', extra_price: 0 }, { id: 'b', name: 'Poulet', extra_price: 500 }] },
    { id: 'h', name: 'À côté', min_choices: 0, max_choices: 1, options: [{ id: 'c', name: 'Avocat', extra_price: 200 }] },
  ],
}

it('calcule le prix avec les choix', () => {
  expect(unitPrice(dish, [])).toBe(2000)
  expect(unitPrice(dish, ['c', 'b'])).toBe(2700)
  expect(chosenOptions(dish, ['c', 'b']).map((option) => option.name)).toEqual(['Poulet', 'Avocat'])
})

it('montre le premier choix oublié', () => {
  expect(missingGroup(dish, ['c'])?.name).toBe('Protéine')
  expect(missingGroup(dish, ['a'])).toBeNull()
})

it('relit un panier gardé et ignore ce qui n’en est pas un', () => {
  const item = { sale_dish_id: 'd', quantity: 2, option_ids: ['a'] }
  expect(parseBasket(JSON.stringify([item, { quantity: 3 }, null, { ...item, quantity: 0 }]))).toEqual([item])
  for (const text of [null, '', '{}', 'abîmé']) expect(parseBasket(text)).toEqual([])
})

it('mène droit au plat', () => {
  expect(dishLink('essai-1', 'abc')).toBe('/vente/essai-1?plat=abc')
})

it('compte les plats de toutes les vendeuses', () => {
  const item = (quantity: number) => ({ sale_dish_id: 'd', quantity, option_ids: [] })
  expect(countDishes({ afi: [item(2), item(1)], rose: [item(3)], vide: [] })).toBe(6)
  expect(countDishes({})).toBe(0)
})

it('regroupe le même plat composé pareil', () => {
  const once = addItem([], { sale_dish_id: 'd', quantity: 1, option_ids: ['a', 'c'] })
  expect(addItem(once, { sale_dish_id: 'd', quantity: 2, option_ids: ['c', 'a'] })).toEqual([{ sale_dish_id: 'd', quantity: 3, option_ids: ['a', 'c'] }])
  expect(addItem(once, { sale_dish_id: 'd', quantity: 1, option_ids: ['b'] })).toHaveLength(2)
})

it('donne les mêmes frais que FedaPay', () => {
  expect([1000, 4590, 5500, 0].map((amount) => paymentFee(amount, 400))).toEqual([42, 191, 229, 0])
})
