/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:01
 * @ Description: Mots des problèmes, et choix qui ne changent pas le prix d'une commande.
 */

export type ClaimKind = 'not_received' | 'missing' | 'different' | 'bad_quality' | 'food_poisoning'

export const CLAIM_WORDS: Record<ClaimKind, string> = {
  not_received: 'Je n’ai rien reçu', missing: 'Il manque quelque chose', different: 'Ce n’est pas ce que j’ai commandé', bad_quality: 'Le plat n’était pas bon', food_poisoning: 'J’ai été malade',
}

interface Group { id: string; name: string; max_choices: number; options: { id: string; name: string; extra_price: number; sold_out: boolean }[] }

/**
 * Garde les groupes à un seul choix où une autre option coûte la même chose que la sienne.
 * Son choix actuel reste proposé, même épuisé : il l'a payé.
 */
export function samePrices(groups: readonly Group[], chosen: readonly string[]): Group[] {
  return groups.flatMap((group) => {
    const mine = group.options.filter((option) => chosen.includes(option.id))
    if (mine.length !== 1) return []
    const options = group.options.filter((option) => option.id === mine[0]!.id || (option.extra_price === mine[0]!.extra_price && !option.sold_out))
    return options.length > 1 ? [{ ...group, options }] : []
  })
}
