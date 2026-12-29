/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:01
 * @ Description: Mots des réclamations pour l'équipe.
 */
import type { TeamClaimsIndex200DataItem } from '@repas/contracts'
import type { Tone } from '@repas/ui'

export const CLAIM_TYPES: Record<TeamClaimsIndex200DataItem['type'], string> = { not_received: 'Rien reçu', missing: 'Il manque quelque chose', different: 'Pas ce qui était commandé', bad_quality: 'Pas bon', food_poisoning: 'Client malade' }
export const CLAIM_STATES: Record<TeamClaimsIndex200DataItem['status'], { label: string; tone: Tone }> = {
  reported: { label: 'Attend la vendeuse', tone: 'neutral' }, to_decide: { label: 'À trancher', tone: 'wait' }, accepted: { label: 'Acceptée', tone: 'ok' }, refused: { label: 'Refusée', tone: 'error' },
}
