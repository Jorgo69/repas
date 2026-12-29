/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:09
 * @ Description: Thème clair ou sombre : suit le téléphone, sauf si la personne a choisi.
 */

export type Theme = 'light' | 'dark'
const KEY = 'theme'

/** Petit script placé dans l'en-tête de la page : pose le thème avant l'affichage, sans éclair blanc. */
export const themeScript = `(function(){var t;try{t=localStorage.getItem('${KEY}')}catch(e){}document.documentElement.dataset.theme=t||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')})()`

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
