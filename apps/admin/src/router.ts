/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:25
 * @ Description: Adresses du back-office. Chaque page se télécharge à sa première ouverture et dit quels rôles elle demande.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 21:55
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
    { path: '/a-verifier', component: () => import('./pages/ModerationPage.vue'), meta: { title: 'Contenus', roles: ['support'], menu: 40 } },
    { path: '/mots', component: () => import('./pages/TermsPage.vue'), meta: { title: 'Mots interdits', roles: [], menu: 70 } },
    { path: '/reglages', component: () => import('./pages/SettingsPage.vue'), meta: { title: 'Réglages', roles: [], menu: 80 } },
    { path: '/equipe', component: () => import('./pages/StaffPage.vue'), meta: { title: 'Équipe', roles: [], menu: 90 } },
    { path: '/journal', component: () => import('./pages/AuditPage.vue'), meta: { title: 'Journal', roles: [], menu: 95 } },
    { path: '/:reste(.*)', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  document.title = to.meta.title
  if (to.meta.public) return true
  if (!member.value && !(await loadMember().catch(() => false))) return { path: '/connexion', query: { retour: to.fullPath } }
  return to.meta.roles && !hasRole(...to.meta.roles) ? '/' : true
})
