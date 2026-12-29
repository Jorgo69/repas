/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:22
 * @ Description: Total à cuisiner, calculé dans le téléphone : il reste juste même sans réseau.
 */

export interface CookedItem { name: string; quantity: number; options: string[] }
export interface ToCook { name: string; quantity: number; options: { name: string; quantity: number }[]; mixes: { text: string; quantity: number }[] }

/** Ajoute au compteur d'un nom. */
function count(totals: Map<string, number>, name: string, quantity: number): void {
  totals.set(name, (totals.get(name) ?? 0) + quantity)
}

/** Du plus grand nombre au plus petit. */
function ranked(totals: Map<string, number>): { name: string; quantity: number }[] {
  return [...totals].map(([name, quantity]) => ({ name, quantity })).sort((a, b) => b.quantity - a.quantity)
}

/** Range tout par plat : combien en tout, combien de chaque choix, combien de chaque mélange. */
export function toCook(orders: readonly { items: readonly CookedItem[] }[]): ToCook[] {
  const dishes = new Map<string, { total: number; options: Map<string, number>; mixes: Map<string, number> }>()
  for (const item of orders.flatMap((order) => order.items)) {
    const dish = dishes.get(item.name) ?? { total: 0, options: new Map(), mixes: new Map() }
    dishes.set(item.name, dish)
    dish.total += item.quantity
    for (const option of item.options) count(dish.options, option, item.quantity)
    count(dish.mixes, item.options.join(', ') || 'Sans choix', item.quantity)
  }
  return [...dishes].map(([name, dish]) => ({
    name, quantity: dish.total, options: ranked(dish.options), mixes: ranked(dish.mixes).map((mix) => ({ text: mix.name, quantity: mix.quantity })),
  })).sort((a, b) => b.quantity - a.quantity)
}

/** Itinéraire dans Google Maps, depuis la position du téléphone. */
export function directions(place: { latitude: number | null; longitude: number | null } | null | undefined): string | null {
  return place?.latitude != null && place.longitude != null ? `https://www.google.com/maps/dir/?api=1&destination=${place.latitude},${place.longitude}` : null
}
