/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:11
 * @ Description: Les liens internes changent de page sans tout recharger, même ceux des composants partagés.
 */

export default defineNuxtPlugin(() => {
  document.addEventListener('click', (event) => {
    const link = (event.target as Element).closest('a')
    const plain = event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey
    // « defaultPrevented » : le lien est déjà pris en charge par NuxtLink
    if (event.defaultPrevented || !plain || !link?.href || link.target || link.origin !== location.origin || link.hasAttribute('download')) return
    event.preventDefault()
    void navigateTo(link.pathname + link.search + link.hash)
  })
})
