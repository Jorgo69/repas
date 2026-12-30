/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 22:38
 * @ Description: Dates du Bénin et semaine type.
 * @ Modified by: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Modified time: Mercredi 30 Décembre 2026 11:26
 */

import { describe, expect, it } from 'vitest'
import { capital, closesSoon, dayChoice, dayOf, fromLocal, sayDay, sayMoment, saySlot, toLocal } from './dates'
import { readWeek, writeWeek } from './week-plan'

describe('dates', () => {
  it('parle à l’heure du Bénin', () => {
    const now = Date.parse('2027-01-05T10:00:00Z')
    expect(sayMoment('2027-01-08T17:00:00Z', now)).toBe('vendredi 18 h')
    expect(sayMoment('2027-02-08T17:30:00Z', now)).toBe('lundi 8 février, 18 h 30')
    expect(saySlot({ starts_at: '2027-01-09T11:00:00Z', ends_at: '2027-01-09T14:00:00Z' })).toBe('samedi 9 janvier, 12 h à 15 h')
    expect(sayDay('2027-01-09')).toBe('samedi 9 janvier')
    expect(dayChoice('2027-01-09')).toEqual({ value: '2027-01-09', name: 'sam.', date: '9 janv.' })
    // 23 h 30 en temps universel : déjà demain à Cotonou
    expect(dayOf('2027-01-09T23:30:00Z')).toBe('2027-01-10')
    expect(toLocal(fromLocal('2027-01-09', '00:15'))).toEqual({ date: '2027-01-09', time: '00:15' })
  })
})

describe('semaine', () => {
  const O = 'order' as const
  const D = 'delivery' as const
  it('lit la semaine habituelle et la récrit', () => {
    const week = [O, O, O, O, O, D, D]
    expect(readWeek(week)).toEqual({ opens_day: 1, closes_day: 5, deliveries: [1, 2] })
    expect(writeWeek({ opens_day: 1, closes_day: 5, slots: [{ days_after_closing: 1 }, { days_after_closing: 2 }] })).toEqual(week)
  })
  it('passe le dimanche, et accepte le même jour', () => {
    expect(readWeek([O, 'both', null, null, null, null, O])).toEqual({ opens_day: 7, closes_day: 2, deliveries: [0] })
    expect(writeWeek({ opens_day: 7, closes_day: 2, slots: [{ days_after_closing: 0 }] })).toEqual([O, 'both', null, null, null, null, O])
    expect(readWeek(Array(7).fill('both'))).toEqual({ opens_day: 1, closes_day: 7, deliveries: [0, 1, 2, 3, 4, 5, 6] })
  })
  it('explique ce qui manque', () => {
    expect(readWeek(Array(7).fill(null))).toContain('commande')
    expect(readWeek([O, null, null, null, null, null, null])).toContain('reçoit')
    expect(readWeek([O, null, O, D, null, null, null])).toContain('se suivre')
  })
})

it('met la majuscule au début seulement', () => {
  expect(capital('samedi 9 janvier')).toBe('Samedi 9 janvier')
  expect(capital('')).toBe('')
})

it('dit « bientôt fermé » dans les dernières 24 heures seulement', () => {
  const now = Date.parse('2027-01-08T17:00:00Z')
  expect(closesSoon('2027-01-09T16:59:00Z', now)).toBe(true)
  expect(closesSoon('2027-01-09T17:00:00Z', now)).toBe(false)
  expect(closesSoon('2027-01-08T17:00:00Z', now)).toBe(false)
})
