<script setup>
import { computed } from 'vue'
import { formatCents } from '../money'

/**
 * Gráfico de barras horizontais: quanto se gastou em cada categoria no mês.
 *
 * - Uma só cor: todas as barras medem a mesma coisa; quem identifica é o nome.
 * - Ordenado do maior para o menor (a API já envia assim).
 * - Cada barra tem o nome e o valor escritos, por isso funciona também como tabela
 *   e não depende da cor (acessível a daltónicos e leitores de ecrã).
 * - Clicar numa barra filtra a lista por essa categoria.
 */
const props = defineProps({
  rows: { type: Array, required: true }, // [{ category_id, name, total_cents }]
  totalCents: { type: Number, required: true },
  selectedCategoryId: { type: Number, default: null },
})

const emit = defineEmits(['select'])

const maxCents = computed(() => Math.max(...props.rows.map((row) => row.total_cents), 1))

const bars = computed(() =>
  props.rows.map((row) => ({
    ...row,
    label: row.name ?? 'Sem categoria',
    widthPercent: (row.total_cents / maxCents.value) * 100,
    sharePercent: props.totalCents ? Math.round((row.total_cents / props.totalCents) * 100) : 0,
  })),
)

function select(bar) {
  if (bar.category_id !== null) {
    emit('select', bar.category_id === props.selectedCategoryId ? null : bar.category_id)
  }
}
</script>

<template>
  <figure class="category-chart">
    <figcaption>Despesas por categoria</figcaption>

    <ul>
      <li v-for="bar in bars" :key="bar.category_id ?? 'none'">
        <button
          type="button"
          class="bar-row"
          :class="{ selected: bar.category_id !== null && bar.category_id === selectedCategoryId }"
          :disabled="bar.category_id === null"
          :title="`${bar.label}: ${formatCents(bar.total_cents)} (${bar.sharePercent}% do mês)`"
          :aria-pressed="bar.category_id !== null ? bar.category_id === selectedCategoryId : undefined"
          @click="select(bar)"
        >
          <span class="bar-label">{{ bar.label }}</span>
          <span class="bar-value">
            {{ formatCents(bar.total_cents) }} <span class="muted">{{ bar.sharePercent }}%</span>
          </span>
          <span class="bar-track" aria-hidden="true">
            <span class="bar-fill" :style="{ width: `${bar.widthPercent}%` }"></span>
          </span>
        </button>
      </li>
    </ul>
  </figure>
</template>
