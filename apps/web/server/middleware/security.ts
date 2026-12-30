/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:41
 * @ Description: Règles données au navigateur sur chaque page : rien d'étranger ne s'exécute, personne ne nous met dans un cadre, un lien secret ne fuit pas.
 */

export default defineEventHandler((event) => {
  const { public: { apiUrl } } = useRuntimeConfig(event)
  const isSecret = /^\/(suivi|livraisons|abonnement)\//.test(event.path)
  setResponseHeaders(event, {
    'Content-Security-Policy': [
      `default-src 'self'`, `script-src 'self' 'unsafe-inline'`, `style-src 'self' 'unsafe-inline'`, `img-src 'self' data: blob: https: ${apiUrl}`,
      `connect-src 'self' ${apiUrl}`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'none'`,
    ].join('; '),
    'X-Content-Type-Options': 'nosniff',
    'Referrer-Policy': isSecret ? 'no-referrer' : 'strict-origin-when-cross-origin',
    'Permissions-Policy': 'geolocation=(self), camera=(), microphone=(), payment=()',
    'Strict-Transport-Security': 'max-age=31536000',
  })
  if (isSecret) setResponseHeader(event, 'X-Robots-Tag', 'noindex, nofollow')
})
