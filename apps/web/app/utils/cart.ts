/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:08
 * @ Description: Panier : prix d'un plat composé, choix qui manque, frais de paiement. Le total vrai est recalculé par l'API.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 10:25
 */

export interface CartOption { id: string; name: string; extra_price: number; sold_out?: boolean }
export interface CartGroup { id: string; name: string; min_choices: number; max_choices: number; options: CartOption[] }
export interface CartDish { id: string; name: string; price: number; left: number; max_per_customer: number | null; option_groups: CartGroup[] }
export interface CartItem { sale_dish_id: string; quantity: number; option_ids: string[] }
/** Un panier par vente, rangé par adresse de vente */
export type Baskets = Record<string, CartItem[]>

/** Relit un panier gardé. Ce qui n'y ressemble pas est ignoré : le téléphone peut contenir n'importe quoi. */
export function parseBasket(text: string | null): CartItem[] {
  try {
    const items: unknown = JSON.parse(text ?? '[]')
    if (!Array.isArray(items)) return []
    return (items as Partial<CartItem>[]).filter((one): one is CartItem => typeof one?.sale_dish_id === 'string' && Number(one.quantity) > 0 && Array.isArray(one.option_ids))
  } catch {
    return []
  }
}

/** Nombre de plats, toutes vendeuses confondues. */
export function countDishes(baskets: Baskets): number {
  return Object.values(baskets).flat().reduce((sum, item) => sum + item.quantity, 0)
}

/** Lien qui ouvre la vente sur ce plat : on ne le cherche pas une deuxième fois. */
export function dishLink(slug: string, saleDishId: string): string {
  return `/vente/${slug}?plat=${saleDishId}`
}

/** Options choisies d'un plat, dans l'ordre de la vendeuse. */
export function chosenOptions(dish: CartDish, optionIds: readonly string[]): CartOption[] {
  return dish.option_groups.flatMap((group) => group.options.filter((option) => optionIds.includes(option.id)))
}

/** Prix d'une portion, choix compris. */
export function unitPrice(dish: CartDish, optionIds: readonly string[]): number {
  return dish.price + chosenOptions(dish, optionIds).reduce((sum, option) => sum + option.extra_price, 0)
}

/** Premier groupe où il manque un choix. */
export function missingGroup(dish: CartDish, optionIds: readonly string[]): CartGroup | null {
  return dish.option_groups.find((group) => group.options.filter((option) => optionIds.includes(option.id)).length < group.min_choices) ?? null
}

/** Ajoute un plat ; le même plat composé pareil augmente la quantité. */
export function addItem(items: readonly CartItem[], item: CartItem): CartItem[] {
  const key = (one: CartItem): string => [one.sale_dish_id, ...[...one.option_ids].sort()].join()
  const same = items.findIndex((one) => key(one) === key(item))
  return same < 0 ? [...items, item] : items.map((one, i) => (i === same ? { ...one, quantity: one.quantity + item.quantity } : one))
}

/** Frais de paiement : l'agrégateur se sert sur le total débité. Même calcul que l'API. */
export function paymentFee(amount: number, rateBp: number): number {
  return Math.round((amount * 10_000) / (10_000 - rateBp)) - amount
}
