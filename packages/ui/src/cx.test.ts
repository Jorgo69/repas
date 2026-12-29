/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:06
 * @ Description: Assemblage des classes.
 */

import { expect, it } from 'vitest'
import { cx } from './cx.ts'

it('garde la dernière classe en cas de conflit et ignore les vides', () => {
  expect(cx('p-2 text-sm', false, null, 'p-4')).toBe('text-sm p-4')
})
