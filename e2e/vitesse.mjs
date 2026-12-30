/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mercredi 30 Décembre 2026 00:49
 * @ Description: Mesure une page comme sur un petit téléphone en 4G lente : node vitesse.mjs <site> <chemin…>
 */

import { chromium, devices } from '@playwright/test'
const B = process.argv[2], paths = process.argv.slice(3), b = await chromium.launch()
for (const p of paths) {
  const c = await b.newContext({ ...devices['Pixel 7'], viewport: { width: 360, height: 740 } }), g = await c.newPage(), d = await c.newCDPSession(g)
  await d.send('Network.enable'); await d.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 1.6e6 / 8, uploadThroughput: 750e3 / 8 }); await d.send('Emulation.setCPUThrottlingRate', { rate: 4 })
  let bytes = 0; const by = {}; const kind = {}
  d.on('Network.responseReceived', (e) => { kind[e.requestId] = e.type }); d.on('Network.loadingFinished', (e) => { bytes += e.encodedDataLength; by[kind[e.requestId]] = (by[kind[e.requestId]] ?? 0) + e.encodedDataLength })
  await g.addInitScript(() => { new PerformanceObserver((l) => { for (const e of l.getEntries()) window.lcp = e.startTime }).observe({ type: 'largest-contentful-paint', buffered: true }); window.cls = 0; new PerformanceObserver((l) => { for (const e of l.getEntries()) window.cls += e.value }).observe({ type: 'layout-shift', buffered: true }) })
  await g.goto(B + p, { waitUntil: 'networkidle' })
  console.log(p, await g.evaluate(() => `premier affichage ${Math.round(performance.getEntriesByName('first-contentful-paint')[0]?.startTime)} ms, contenu ${Math.round(window.lcp)} ms, décalage ${window.cls.toFixed(3)}`), Math.round(bytes / 1024) + ' Ko', Object.entries(by).map(([k, v]) => k + ' ' + Math.round(v / 1024)).join(', '))
  await c.close()
}
await b.close()
