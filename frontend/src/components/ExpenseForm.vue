<script setup>
import { reactive, ref, watch } from 'vue'
import { api } from '../api'
import { CATEGORIES } from '../categories'
import { centsToInput, parseAmountToCents, todayIso } from '../money'

/**
 * Formulário para criar uma despesa, ou editar quando recebe `expense`.
 */
const props = defineProps({
  expense: { type: Object, default: null },
})

const emit = defineEmits(['saved', 'cancel'])

const form = reactive(emptyForm())
const errors = ref({})
const generalError = ref('')
const submitting = ref(false)

function emptyForm() {
  return { description: '', amount: '', spent_on: todayIso(), category: 'food' }
}

function fillFrom(expense) {
  Object.assign(
    form,
    expense
      ? {
          description: expense.description,
          amount: centsToInput(expense.amount_cents),
          spent_on: expense.spent_on,
          category: expense.category,
        }
      : emptyForm(),
  )
  errors.value = {}
  generalError.value = ''
}

watch(() => props.expense, fillFrom, { immediate: true })

async function submit() {
  errors.value = {}
  generalError.value = ''

  const amountCents = parseAmountToCents(form.amount)
  if (amountCents === null) {
    errors.value = { amount_cents: ['Indique um valor válido, ex.: 12,50'] }
    return
  }

  const body = {
    description: form.description,
    amount_cents: amountCents,
    spent_on: form.spent_on,
    category: form.category,
  }

  submitting.value = true
  try {
    const response = props.expense
      ? await api(`/expenses/${props.expense.id}`, { method: 'PUT', body })
      : await api('/expenses', { method: 'POST', body })

    if (!props.expense) {
      fillFrom(null)
    }
    emit('saved', response.data)
  } catch (error) {
    if (error.status === 422) {
      errors.value = error.fieldErrors
    } else if (error.status === 404) {
      generalError.value = 'Esta despesa já não existe.'
    } else {
      generalError.value = 'Não foi possível guardar. Tente novamente.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <form class="expense-form" novalidate @submit.prevent="submit">
    <label class="span-2">
      Descrição
      <input v-model="form.description" type="text" maxlength="255" required placeholder="Ex.: Supermercado" />
    </label>
    <p v-if="errors.description" class="error span-2">{{ errors.description[0] }}</p>

    <label>
      Valor (€)
      <input v-model="form.amount" type="text" inputmode="decimal" required placeholder="0,00" />
    </label>

    <label>
      Data
      <input v-model="form.spent_on" type="date" :max="todayIso()" required />
    </label>
    <p v-if="errors.amount_cents" class="error">{{ errors.amount_cents[0] }}</p>
    <p v-if="errors.spent_on" class="error">{{ errors.spent_on[0] }}</p>

    <label class="span-2">
      Categoria
      <select v-model="form.category" required>
        <option v-for="category in CATEGORIES" :key="category.value" :value="category.value">
          {{ category.label }}
        </option>
      </select>
    </label>
    <p v-if="errors.category" class="error span-2">{{ errors.category[0] }}</p>

    <p v-if="generalError" class="error span-2">{{ generalError }}</p>

    <div class="actions span-2">
      <button type="submit" :disabled="submitting">
        {{ submitting ? 'A guardar…' : expense ? 'Guardar alterações' : 'Adicionar despesa' }}
      </button>
      <button v-if="expense" type="button" class="secondary" @click="emit('cancel')">Cancelar</button>
    </div>
  </form>
</template>
