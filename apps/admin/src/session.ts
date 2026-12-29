/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:25
 * @ Description: Le membre connecté et ses droits. L'API vérifie toujours ; ici on cache seulement ce qui ne sert à rien.
 */

import { ApiError, teamMe, type TeamMe200 } from '@repas/contracts'
import { ref } from 'vue'

export const member = ref<TeamMe200 | null>(null)

/** Relit la session. Rend faux si personne n'est connecté. */
export async function loadMember(): Promise<boolean> {
  try {
    member.value = await teamMe()
    return true
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      member.value = null
      return false
    }
    throw error
  }
}

/** Dit si le membre a l'un de ces rôles. L'administrateur les a tous. */
export function hasRole(...roles: string[]): boolean {
  return Boolean(member.value?.roles.some((role) => role === 'admin' || roles.includes(role)))
}
