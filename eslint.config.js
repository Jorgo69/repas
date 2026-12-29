/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:06
 * @ Description: Règles de qualité du code TypeScript et Vue.
 */

import js from '@eslint/js'
import vue from 'eslint-plugin-vue'
import ts from 'typescript-eslint'

export default ts.config(
  { ignores: ['**/node_modules', '**/.nuxt', '**/.output', '**/dist', '**/generated', 'apps/api', 'prive', 'maquettes', '**/coverage'] },
  js.configs.recommended,
  ...ts.configs.recommended,
  ...vue.configs['flat/recommended'],
  { files: ['**/*.vue'], languageOptions: { parserOptions: { parser: ts.parser } } },
  {
    rules: {
      // Les variables inconnues sont déjà vérifiées par TypeScript
      'no-undef': 'off',
      'max-lines': ['error', 300],
      'vue/multi-word-component-names': 'off',
      'vue/max-attributes-per-line': 'off',
      'vue/singleline-html-element-content-newline': 'off',
      'vue/html-self-closing': 'off',
      'vue/require-default-prop': 'off',
      // Le contenu venu d'une personne ne devient jamais du HTML
      'vue/no-v-html': 'error',
    },
  },
)
