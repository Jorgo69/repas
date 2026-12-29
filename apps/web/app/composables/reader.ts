/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:21
 * @ Description: Email de la personne, gardé sur l'appareil : elle ne le tape qu'une fois.
 */

/** Même email pour suivre une boutique et attendre un plat. */
export function useReaderEmail(): Ref<string> {
  const email = ref('')
  onMounted(() => {
    try { email.value = localStorage.getItem('email-nouvelles') ?? '' } catch { /* Stockage refusé : elle le tape */ }
    watch(email, (value) => { try { localStorage.setItem('email-nouvelles', value) } catch { /* Rien à garder */ } })
  })
  return email
}
