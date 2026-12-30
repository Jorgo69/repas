/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:25
 * @ Description: Adresses du back-office. Chaque page se télécharge à sa première ouverture et dit quels rôles elle demande.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */

import { createRouter, createWebHistory } from 'vue-router'
import { hasRole, loadMember, member } from './session'

declare module 'vue-router' {
  interface RouteMeta {
    title: string
    /** Rôles acceptés ; vide = toute l'équipe */
    roles?: string[]
    /** Rang dans le menu ; absent = pas dans le menu */
    menu?: number
    public?: boolean
  }
}

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/connexion', component: () => import('./pages/LoginPage.vue'), meta: { title: 'Connexion', public: true } },
    { path: '/', component: () => import('./pages/HomePage.vue'), meta: { title: 'À faire', menu: 1 } },
    { path: '/comptes', component: () => import('./pages/ShopReviewsPage.vue'), meta: { title: 'Comptes à valider', roles: ['verification'], menu: 10 } },
    { path: '/boutiques', component: () => import('./pages/ShopsPage.vue'), meta: { title: 'Boutiques', roles: ['verification', 'support'], menu: 20 } },
    { path: '/commandes', component: () => import('./pages/OrdersPage.vue'), meta: { title: 'Commandes', roles: ['support', 'finance'], menu: 30 } },
    { path: '/reclamations', component: () => import('./pages/ClaimsPage.vue'), meta: { title: 'Réclamations', roles: ['support'], menu: 24 } },
    { path: '/aide', component: () => import('./pages/HelpPage.vue'), meta: { title: 'Demandes d’aide', roles: ['support'], menu: 26 } },
    { path: '/remboursements', component: () => import('./pages/RefundsPage.vue'), meta: { title: 'Remboursements', roles: ['finance'], menu: 32 } },
    { path: '/retraits', component: () => import('./pages/WithdrawalsPage.vue'), meta: { title: 'Retraits', roles: ['finance'], menu: 34 } },
    { path: '/paiements', component: () => import('./pages/PaymentIssuesPage.vue'), meta: { title: 'Paiements à regarder', roles: ['finance'], menu: 36 } },
    { path: '/caisse', component: () => import('./pages/CashPage.vue'), meta: { title: 'Caisse', roles: ['finance'], menu: 38 } },
    { path: '/a-verifier', component: () => import('./pages/ModerationPage.vue'), meta: { title: 'Contenus', roles: ['support'], menu: 40 } },
    { path: '/catalogue', component: () => import('./pages/CatalogPage.vue'), meta: { title: 'Catalogue', roles: ['catalog'], menu: 50 } },
    { path: '/villes', component: () => import('./pages/PlacesPage.vue'), meta: { title: 'Villes et livraison', roles: [], menu: 60 } },
    { path: '/mots', component: () => import('./pages/TermsPage.vue'), meta: { title: 'Mots interdits', roles: [], menu: 70 } },
    { path: '/reglages', component: () => import('./pages/SettingsPage.vue'), meta: { title: 'Réglages', roles: [], menu: 80 } },
    { path: '/equipe', component: () => import('./pages/StaffPage.vue'), meta: { title: 'Équipe', roles: [], menu: 90 } },
    { path: '/journal', component: () => import('./pages/AuditPage.vue'), meta: { title: 'Journal', roles: [], menu: 95 } },
    { path: '/technique', component: () => import('./pages/SystemPage.vue'), meta: { title: 'État technique', roles: [], menu: 98 } },
    { path: '/:reste(.*)', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  document.title = to.meta.title
  if (to.meta.public) return true
  if (!member.value && !(await loadMember().catch(() => false))) return { path: '/connexion', query: { retour: to.fullPath } }
  return to.meta.roles && !hasRole(...to.meta.roles) ? '/' : true
})
