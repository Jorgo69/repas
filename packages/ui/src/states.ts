/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:10
 * @ Description: Les états d'une commande, d'un compte et d'un retrait : leur mot, leur couleur et leur icône, à un seul endroit.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mardi 29 Décembre 2026 23:45
 */

import { Bike, Check, ChefHat, CircleAlert, Clock, X } from '@lucide/vue'
import type { Component } from 'vue'

export type Tone = 'neutral' | 'ok' | 'wait' | 'error' | 'action'
interface State { label: string; tone: Tone; icon: Component }

export const STATES = {
  to_pay: { label: 'À payer', tone: 'wait', icon: Clock },
  expired: { label: 'Non payée', tone: 'neutral', icon: X },
  paid: { label: 'Payée', tone: 'ok', icon: Check },
  preparing: { label: 'En préparation', tone: 'wait', icon: ChefHat },
  on_the_way: { label: 'En route', tone: 'action', icon: Bike },
  ready_for_pickup: { label: 'Prête', tone: 'action', icon: Check },
  customer_absent: { label: 'Client absent', tone: 'error', icon: CircleAlert },
  delivered: { label: 'Livrée', tone: 'ok', icon: Check },
  cancelled: { label: 'Annulée', tone: 'error', icon: X },
  to_review: { label: 'À vérifier', tone: 'wait', icon: Clock },
  approved: { label: 'Validé', tone: 'ok', icon: Check },
  to_fix: { label: 'À corriger', tone: 'error', icon: CircleAlert },
  incomplete: { label: 'À finir', tone: 'wait', icon: Clock },
  refused: { label: 'Refusé', tone: 'error', icon: X },
  suspended: { label: 'Suspendu', tone: 'error', icon: X },
  requested: { label: 'Demandé', tone: 'wait', icon: Clock },
  taken: { label: 'En cours', tone: 'wait', icon: Clock },
  to_do: { label: 'À faire', tone: 'wait', icon: Clock },
  to_retry: { label: 'À reprendre', tone: 'error', icon: CircleAlert },
  failed: { label: 'Échoué', tone: 'error', icon: X },
  sent: { label: 'Versé', tone: 'ok', icon: Check },
} satisfies Record<string, State>

export type StateName = keyof typeof STATES
