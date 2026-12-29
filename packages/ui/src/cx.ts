/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:06
 * @ Description: Assemble des classes Tailwind : la dernière l'emporte quand deux se contredisent.
 */

import { twMerge } from 'tailwind-merge'

/** Assemble des classes, en ignorant les vides. */
export function cx(...classes: (string | false | null | undefined)[]): string {
  return twMerge(classes.filter(Boolean).join(' '))
}
