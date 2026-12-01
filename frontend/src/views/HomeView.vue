<script setup>
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '../api'
import { auth, logout } from '../auth'
import { categoryLabel } from '../categories'
import ExpenseForm from '../components/ExpenseForm.vue'
import { formatCents, formatDate, todayIso } from '../money'

const router = useRouter()

const month = ref(todayIso().slice(0, 7)) // "AAAA-MM"
const expenses = ref([])
const totalCents = ref(0)
const loading = ref(false)
const loadError = ref('')
const editing = ref(null)

const monthTitle = computed(() => {
  const [year, monthNumber] = month.value.split('-').map(Number)
  const label = new Date(year, monthNumber - 1, 1).toLocaleDateString('pt-PT', { month: 'long', year: 'numeric' })
  return label.charAt(0).toUpperCase() + label.slice(1)
})

const isCurrentMonth = computed(() => month.value === todayIso().slice(0, 7))

async function loadExpenses() {
  loading.value = true
  loadError.value = ''
  try {
    const response = await api(`/expenses?month=${encodeURIComponent(month.value)}`)
    expenses.value = response.data
    totalCents.value = response.meta.total_cents
  } catch {
    loadError.value = 'Não foi possível carregar as despesas.'
  } finally {
    loading.value = false
  }
}

watch(month, loadExpenses, { immediate: true })

function shiftMonth(offset) {
  const [year, monthNumber] = month.value.split('-').map(Number)
  const date = new Date(year, monthNumber - 1 + offset, 1)
  month.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
}

function onSaved() {
  editing.value = null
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
  if (editing.value?.id === expense.id) {
    editing.value = null
  }
  loadExpenses()
}

async function handleLogout() {
  try {
    await logout()
  } finally {
    router.replace({ name: 'login' })
  }
}
</script>

<template>
  <main class="page">
    <header class="page-header">
      <div>
        <h1>As minhas despesas</h1>
        <p class="muted">{{ auth.user?.name }}</p>
      </div>
      <button type="button" class="secondary" @click="handleLogout">Sair</button>
    </header>

    <section class="card">
      <h2>{{ editing ? 'Editar despesa' : 'Nova despesa' }}</h2>
      <ExpenseForm :expense="editing" @saved="onSaved" @cancel="editing = null" />
    </section>

    <section class="card">
      <div class="month-nav">
        <button type="button" class="secondary" aria-label="Mês anterior" @click="shiftMonth(-1)">‹</button>
        <h2>{{ monthTitle }}</h2>
        <button
          type="button"
          class="secondary"
          aria-label="Mês seguinte"
          :disabled="isCurrentMonth"
          @click="shiftMonth(1)"
        >
          ›
        </button>
      </div>

      <p class="total">
        Total do mês <strong>{{ formatCents(totalCents) }}</strong>
      </p>

      <p v-if="loadError" class="error">{{ loadError }}</p>
      <p v-else-if="loading && !expenses.length" class="muted">A carregar…</p>
      <p v-else-if="!expenses.length" class="muted">Sem despesas neste mês.</p>

      <ul v-else class="expense-list">
        <li v-for="expense in expenses" :key="expense.id" :class="{ selected: editing?.id === expense.id }">
          <div class="expense-info">
            <strong>{{ expense.description }}</strong>
            <span class="muted">{{ formatDate(expense.spent_on) }} · {{ categoryLabel(expense.category) }}</span>
          </div>
          <span class="expense-amount">{{ formatCents(expense.amount_cents) }}</span>
          <div class="expense-actions">
            <button type="button" class="link" @click="editing = expense">Editar</button>
            <button type="button" class="link danger" @click="remove(expense)">Eliminar</button>
          </div>
        </li>
      </ul>
    </section>
  </main>
</template>
