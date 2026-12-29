/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:13
 * @ Description: Écrit et relit les choix d'un plat modèle en texte : une ligne par choix, « Poulet + 500 ».
 */

interface Option { name: string; extra_price: number }

/** Choix vers texte. */
export function writeOptions(options: readonly Option[]): string {
  return options.map((option) => (option.extra_price ? `${option.name} + ${option.extra_price}` : option.name)).join('\n')
}

/** Texte vers choix ; les lignes vides sont ignorées. */
export function readOptions(text: string): Option[] {
  return text.split('\n').map((line) => line.trim()).filter(Boolean).map((line) => {
    const price = /^(.*\S)\s*\+\s*([\d\s]+)\s*F?$/u.exec(line)
    return price ? { name: price[1]!, extra_price: Number(price[2]!.replace(/\s/g, '')) } : { name: line, extra_price: 0 }
  })
}
