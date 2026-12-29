/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:06
 * @ Description: Démarrage du back-office.
 */

import { createApp } from 'vue'
import App from './App.vue'
import { router } from './router'
import './main.css'

createApp(App).use(router).mount('#app')
