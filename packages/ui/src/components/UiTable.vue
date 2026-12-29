<!--
  @ Author: Ibra Le Jorgo
  @ Email: ibralejorgo@gmail.com
  @ Create Time: Mardi 29 Décembre 2026 21:10
  @ Description: Tableau du back-office : une ligne par élément, montants à droite, défilement sur petit écran.
-->
<script setup lang="ts" generic="T extends { id: string }">
export interface Column<Row> { key: string; label: string; end?: boolean; value?: (row: Row) => string | number | null }
defineProps<{ caption: string; columns: Column<T>[]; rows: readonly T[] }>()
defineSlots<Record<string, (props: { row: T }) => unknown>>()
</script>

<template>
  <div class="overflow-x-auto rounded-card border border-line" tabindex="0" role="region" :aria-label="caption">
    <table class="w-full min-w-170 border-collapse tabular-nums">
      <caption class="sr-only">{{ caption }}</caption>
      <thead class="bg-block text-help text-soft">
        <tr>
          <th v-for="column in columns" :key="column.key" scope="col" class="px-3.5 py-3 font-semibold" :class="column.end ? 'text-right' : 'text-left'">{{ column.label }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in rows" :key="row.id" class="border-t border-line">
          <td v-for="column in columns" :key="column.key" class="px-3.5 py-2" :class="column.end && 'text-right'">
            <slot :name="column.key" :row>{{ column.value?.(row) }}</slot>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
