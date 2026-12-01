<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { api } from '../api'
import { categories, loadCategories } from '../categories'
import AppHeader from '../components/AppHeader.vue'
import CategoryChart from '../components/CategoryChart.vue'
import ExpenseForm from '../components/ExpenseForm.vue'
import { formatCents, formatDate, todayIso } from '../money'

const month = ref(todayIso().slice(0, 7)) // "AAAA-MM"
const categoryFilter = ref(null)
const search = ref('')
const debouncedSearch = ref('')

const expenses = ref([])
const meta = ref({ total_cents: 0, month_total_cents: 0, by_category: [] })
const loading = ref(false)
const loadError = ref('')
const editing = ref(null)
const dialog = ref(null)
const formKey = ref(0) // mudar a key recria o formulário vazio a cada abertura

const monthTitle = computed(() => {
  const [year, monthNumber] = month.value.split('-').map(Number)
  const label = new Date(year, monthNumber - 1, 1).toLocaleDateString('pt-PT', { month: 'long', year: 'numeric' })
  return label.charAt(0).toUpperCase() + label.slice(1)
})

const isCurrentMonth = computed(() => month.value === todayIso().slice(0, 7))
const hasFilters = computed(() => categoryFilter.value !== null || debouncedSearch.value !== '')

// Espera 300 ms depois da última tecla antes de pesquisar (evita um pedido por letra).
let searchTimer = null
watch(search, (value) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    debouncedSearch.value = value.trim()
  }, 300)
})

let latestRequest = 0

async function loadExpenses() {
  const requestId = ++latestRequest
  loading.value = true
  loadError.value = ''

  const params = new URLSearchParams({ month: month.value })
  if (categoryFilter.value !== null) params.set('category_id', categoryFilter.value)
  if (debouncedSearch.value) params.set('search', debouncedSearch.value)

  try {
    const response = await api(`/expenses?${params}`)
    // Ignora respostas antigas que cheguem depois de uma mais recente.
    if (requestId !== latestRequest) return
    expenses.value = response.data
    meta.value = response.meta
  } catch {
    if (requestId === latestRequest) loadError.value = 'Não foi possível carregar as despesas.'
  } finally {
    if (requestId === latestRequest) loading.value = false
  }
}

watch([month, categoryFilter, debouncedSearch], loadExpenses, { immediate: true })

onMounted(() => {
  loadCategories().catch(() => {
    loadError.value = 'Não foi possível carregar as categorias.'
  })
})

function shiftMonth(offset) {
  const [year, monthNumber] = month.value.split('-').map(Number)
  const date = new Date(year, monthNumber - 1 + offset, 1)
  month.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
}

function clearFilters() {
  categoryFilter.value = null
  search.value = ''
  debouncedSearch.value = ''
}

/**
 * Popup da despesa: usa o <dialog> nativo do HTML, que já prende o foco
 * dentro da janela, fecha com Esc e escurece o resto da página.
 */
async function openDialog(expense = null) {
  editing.value = expense
  formKey.value++
  await nextTick()
  dialog.value.showModal()
}

function closeDialog() {
  dialog.value.close()
}

// Chamado sempre que o popup fecha (botão, Esc ou clique fora)
function onDialogClose() {
  editing.value = null
}

// Clicar no fundo escurecido (fora da janela) fecha o popup
function onDialogClick(event) {
  if (event.target === dialog.value) {
    closeDialog()
  }
}

function onSaved() {
  closeDialog()
  loadExpenses()
}

async function remove(expense) {
  if (!window.confirm(`Eliminar "${expense.description}"?`)) {
    return
  }
  try {
    await api(`/expenses/${expense.id}`, { method: 'DELETE' })
  } catch (error) {
    if (error.status !== 404) {
      window.alert('Não foi possível eliminar. Tente novamente.')
      return
    }
  }
  loadExpenses()
}
</script>

<template>
  <AppHeader />

  <main class="page">
    <div class="title-row">
      <h1 class="large-title">As minhas despesas</h1>
      <button type="button" class="add-button" @click="openDialog()">
        <span aria-hidden="true">+</span> Nova despesa
      </button>
    </div>

    <!-- Resumo do mês -->
    <section class="card" aria-labelledby="month-title">
      <div class="month-nav">
        <button type="button" class="secondary icon-button" aria-label="Mês anterior" @click="shiftMonth(-1)">
          ‹
        </button>
        <h2 id="month-title">{{ monthTitle }}</h2>
        <button
          type="button"
          class="secondary icon-button"
          aria-label="Mês seguinte"
          :disabled="isCurrentMonth"
          @click="shiftMonth(1)"
        >
          ›
        </button>
      </div>

      <div class="hero-total">
        <span class="muted">Total do mês</span>
        <strong>{{ formatCents(meta.month_total_cents) }}</strong>
      </div>

      <CategoryChart
        v-if="meta.by_category.length"
        :rows="meta.by_category"
        :total-cents="meta.month_total_cents"
        :selected-category-id="categoryFilter"
        @select="categoryFilter = $event"
      />
    </section>

    <!-- Lista -->
    <section class="card">
      <h2>Despesas</h2>

      <div class="filters">
        <label>
          Categoria
          <select v-model="categoryFilter">
            <option :value="null">Todas</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
        </label>
        <label>
          Pesquisar
          <input v-model="search" type="search" maxlength="100" placeholder="Descrição…" />
        </label>
      </div>

      <p v-if="hasFilters" class="filter-summary">
        <span>
          {{ expenses.length }} {{ expenses.length === 1 ? 'despesa' : 'despesas' }} ·
          <strong>{{ formatCents(meta.total_cents) }}</strong>
        </span>
        <button type="button" class="link" @click="clearFilters">Limpar filtros</button>
      </p>

      <p v-if="loadError" class="error">{{ loadError }}</p>
      <p v-else-if="loading && !expenses.length" class="muted">A carregar…</p>
      <p v-else-if="!expenses.length" class="muted">
        {{ hasFilters ? 'Nenhuma despesa corresponde aos filtros.' : 'Sem despesas neste mês.' }}
      </p>

      <ul v-else class="expense-list">
        <li v-for="expense in expenses" :key="expense.id" :class="{ selected: editing?.id === expense.id }">
          <div class="expense-info">
            <strong>{{ expense.description }}</strong>
            <span class="expense-meta">
              {{ formatDate(expense.spent_on) }}
              <span class="chip" :class="{ empty: !expense.category }">
                {{ expense.category?.name ?? 'Sem categoria' }}
              </span>
            </span>
          </div>
          <span class="expense-amount">{{ formatCents(expense.amount_cents) }}</span>
          <div class="expense-actions">
            <button type="button" class="link" @click="openDialog(expense)">Editar</button>
            <button type="button" class="link danger" @click="remove(expense)">Eliminar</button>
          </div>
        </li>
      </ul>
    </section>
  </main>

  <!-- Popup: nova despesa / editar despesa -->
  <dialog
    ref="dialog"
    class="sheet"
    aria-labelledby="sheet-title"
    @close="onDialogClose"
    @click="onDialogClick"
  >
    <div class="sheet-header">
      <h2 id="sheet-title">{{ editing ? 'Editar despesa' : 'Nova despesa' }}</h2>
      <button type="button" class="secondary icon-button close-button" aria-label="Fechar" @click="closeDialog">
        ×
      </button>
    </div>
    <div class="sheet-body">
      <ExpenseForm :key="formKey" :expense="editing" cancellable @saved="onSaved" @cancel="closeDialog" />
    </div>
  </dialog>
</template>
