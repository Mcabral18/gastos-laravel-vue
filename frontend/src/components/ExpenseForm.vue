<script setup>
import { reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '../api'
import { categories } from '../categories'
import { centsToInput, parseAmountToCents, todayIso } from '../money'

/**
 * Formulário para criar uma despesa, ou editar quando recebe `expense`.
 */
const props = defineProps({
  expense: { type: Object, default: null },
  // Mostra "Cancelar" também ao criar (útil quando o formulário está num popup)
  cancellable: { type: Boolean, default: false },
})

const emit = defineEmits(['saved', 'cancel'])

const form = reactive(emptyForm())
const errors = ref({})
const generalError = ref('')
const submitting = ref(false)

function emptyForm(categoryId = categories.value[0]?.id ?? null) {
  return { description: '', amount: '', spent_on: todayIso(), category_id: categoryId }
}

function fillFrom(expense) {
  Object.assign(
    form,
    expense
      ? {
          description: expense.description,
          amount: centsToInput(expense.amount_cents),
          spent_on: expense.spent_on,
          category_id: expense.category_id,
        }
      : // Ao limpar depois de guardar, mantém a última categoria usada
        emptyForm(form.category_id ?? categories.value[0]?.id ?? null),
  )
  errors.value = {}
  generalError.value = ''
}

watch(() => props.expense, fillFrom, { immediate: true })

// As categorias chegam da API depois do formulário aparecer: escolhe a primeira por omissão.
watch(categories, (list) => {
  if (!props.expense && form.category_id === null && list.length) {
    form.category_id = list[0].id
  }
})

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
    category_id: form.category_id,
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
      <input
        v-model="form.description"
        type="text"
        maxlength="255"
        required
        autofocus
        placeholder="Ex.: Supermercado"
      />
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
      <select v-model="form.category_id">
        <option v-for="category in categories" :key="category.id" :value="category.id">
          {{ category.name }}
        </option>
        <option :value="null">Sem categoria</option>
      </select>
    </label>
    <p v-if="errors.category_id" class="error span-2">{{ errors.category_id[0] }}</p>
    <p v-if="!categories.length" class="muted span-2">
      Ainda não tem categorias. <RouterLink :to="{ name: 'categories' }">Criar categorias</RouterLink>
    </p>

    <p v-if="generalError" class="error span-2">{{ generalError }}</p>

    <div class="actions span-2">
      <button type="submit" :disabled="submitting">
        {{ submitting ? 'A guardar…' : expense ? 'Guardar alterações' : 'Adicionar despesa' }}
      </button>
      <button v-if="expense || cancellable" type="button" class="secondary" @click="emit('cancel')">
        Cancelar
      </button>
    </div>
  </form>
</template>
