/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:08
 * @ Description: Panier : prix d'un plat composé, choix qui manque, frais de paiement. Le total vrai est recalculé par l'API.
 */

export interface CartOption { id: string; name: string; extra_price: number; sold_out?: boolean }
export interface CartGroup { id: string; name: string; min_choices: number; max_choices: number; options: CartOption[] }
export interface CartDish { id: string; name: string; price: number; left: number; max_per_customer: number | null; option_groups: CartGroup[] }
export interface CartItem { sale_dish_id: string; quantity: number; option_ids: string[] }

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
