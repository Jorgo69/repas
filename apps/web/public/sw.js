/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 23:22
 * @ Description: Ouvre sans réseau les pages de livraison et de cuisine. Ne garde aucune donnée de l'API.
 */

const CACHE = 'pages-1'
const PAGES = ['/livraisons/', '/ma-boutique/ventes/']
const MAX_FILES = 200

self.addEventListener('install', () => self.skipWaiting())
self.addEventListener('activate', (event) => event.waitUntil((async () => {
  for (const name of await caches.keys()) if (name !== CACHE) await caches.delete(name)
  await self.clients.claim()
})()))

/** Garde une réponse réussie, et jette les plus vieilles au-delà de la limite. */
async function keep(request, response) {
  if (!response.ok) return
  const cache = await caches.open(CACHE)
  await cache.put(request, response)
  const all = await cache.keys()
  await Promise.all(all.slice(0, Math.max(0, all.length - MAX_FILES)).map((old) => cache.delete(old)))
}

// La page ouverte donne la liste de ses fichiers
self.addEventListener('message', (event) => event.waitUntil(Promise.allSettled(event.data.map(async (url) => {
  if (!(await caches.match(url))) await keep(url, await fetch(url))
}))))

self.addEventListener('fetch', (event) => {
  const { request } = event
  const url = new URL(request.url)
  if (request.method !== 'GET' || url.origin !== location.origin) return
  // Fichiers du site : leur nom change à chaque version, la copie est toujours bonne
  if (url.pathname.startsWith('/_nuxt/')) {
    event.respondWith((async () => {
      const known = await caches.match(request)
      if (known) return known
      const fresh = await fetch(request)
      event.waitUntil(keep(request, fresh.clone()))
      return fresh
    })())
  } else if (request.mode === 'navigate' && PAGES.some((page) => url.pathname.startsWith(page))) {
    // Page : le réseau d'abord, la copie s'il manque
    event.respondWith((async () => {
      try {
        const fresh = await fetch(request)
        event.waitUntil(keep(url.pathname, fresh.clone()))
        return fresh
      } catch (error) {
        const known = await caches.match(url.pathname)
        if (known) return known
        throw error
      }
    })())
  }
})
