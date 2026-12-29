/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:42
 * @ Description: La détection de l'écran donne la même réponse que l'API, sur les mêmes cas.
 */

import { expect, it } from 'vitest'
import cases from '../../../apps/api/tests/fixtures/contact-cases.json'
import { contactWarning, findContact } from './contact.ts'

it.each(cases.refused)('trouve : %s', (text) => expect(findContact(text)).not.toBeNull())
it.each(cases.allowed)('laisse passer : %s', (text) => expect(contactWarning(text)).toBeNull())
