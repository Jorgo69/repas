/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Envoi d'une photo et suivi de son contrôle, pour UiPhotoPicker.
 */

import { filesShow, filesStore, type FilesStoreBodyPurpose } from '@repas/contracts'
import type { SentPhoto } from '@repas/ui'

/** Fonctions à donner au choix de photo, selon l'usage. */
export function usePhoto(purpose: FilesStoreBodyPurpose): { send: (file: File) => Promise<SentPhoto>; follow: (id: string) => Promise<SentPhoto> } {
  return { send: (file) => filesStore({ file, purpose }), follow: (id) => filesShow(id) }
}
