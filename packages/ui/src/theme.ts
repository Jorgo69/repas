/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:09
 * @ Description: Thème clair pour tout le monde, même si le téléphone est en sombre : la nourriture se montre sur fond clair. Sombre seulement si la personne l'a choisi.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 07:57
 */

export type Theme = 'light' | 'dark'
const KEY = 'theme'

/** Petit script placé dans l'en-tête de la page : pose le thème avant l'affichage, sans éclair blanc. */
export const themeScript = `(function(){var t;try{t=localStorage.getItem('${KEY}')}catch(e){}document.documentElement.dataset.theme=t||'light'})()`

/** Thème affiché en ce moment. */
export function currentTheme(): Theme {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'
}

/** Applique un thème et le garde sur l'appareil. */
export function setTheme(theme: Theme): void {
  document.documentElement.dataset.theme = theme
  try {
    localStorage.setItem(KEY, theme)
  } catch {
    // Navigation privée : le choix vaut pour cette visite seulement
  }
}
