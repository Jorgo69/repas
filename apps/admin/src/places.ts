/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 15:49
 * @ Description: Position d'un lieu, copiée d'une carte.
 */

/** « 6.3733, 2.4106 », comme le copie Google Maps. Rien si ce n'est pas une position. */
export function readPosition(text: string): { latitude: number; longitude: number } | null {
  const found = /^\s*(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)\s*$/.exec(text)
  return found ? { latitude: Number(found[1]), longitude: Number(found[2]) } : null
}

/** Position vers texte, pour la corriger. */
export function writePosition(place: { latitude: number | null; longitude: number | null }): string {
  return place.latitude === null || place.longitude === null ? '' : `${place.latitude}, ${place.longitude}`
}

/** Carte ouverte sur ce lieu ; sans position, sur sa recherche. */
export function mapLink(place: { name: string; latitude: number | null; longitude: number | null }, city = ''): string {
  if (place.latitude === null || place.longitude === null) return `https://www.openstreetmap.org/search?query=${encodeURIComponent(`${place.name} ${city}`.trim())}`
  return `https://www.openstreetmap.org/?mlat=${place.latitude}&mlon=${place.longitude}#map=17/${place.latitude}/${place.longitude}`
}
