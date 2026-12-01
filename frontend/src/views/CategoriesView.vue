<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../api'
import { categories, loadCategories } from '../categories'
import AppHeader from '../components/AppHeader.vue'

const newName = ref('')
const createError = ref('')
const creating = ref(false)

const editingId = ref(null)
const editingName = ref('')
const editError = ref('')

const loadError = ref('')

onMounted(async () => {
  try {
    await loadCategories({ force: true })
  } catch {
    loadError.value = 'Não foi possível carregar as categorias.'
  }
})

function firstError(error, fallback) {
  return error.fieldErrors?.name?.[0] ?? fallback
}

async function create() {
  creating.value = true
  createError.value = ''
  try {
    await api('/categories', { method: 'POST', body: { name: newName.value } })
    newName.value = ''
    await loadCategories({ force: true })
  } catch (error) {
    createError.value = firstError(error, 'Não foi possível criar a categoria.')
  } finally {
    creating.value = false
  }
}

function startEditing(category) {
  editingId.value = category.id
  editingName.value = category.name
  editError.value = ''
}

async function saveEdit(category) {
  editError.value = ''
  try {
    await api(`/categories/${category.id}`, { method: 'PUT', body: { name: editingName.value } })
    editingId.value = null
    await loadCategories({ force: true })
  } catch (error) {
    editError.value = firstError(error, 'Não foi possível guardar.')
  }
}

async function remove(category) {
  const warning = category.expenses_count
    ? `\n\nAs ${category.expenses_count} despesas desta categoria não serão eliminadas: ficam "Sem categoria".`
    : ''
  if (!window.confirm(`Eliminar a categoria "${category.name}"?${warning}`)) {
    return
  }
  try {
    await api(`/categories/${category.id}`, { method: 'DELETE' })
  } catch (error) {
    if (error.status !== 404) {
      window.alert('Não foi possível eliminar. Tente novamente.')
      return
    }
  }
  await loadCategories({ force: true })
}
</script>

<template>
  <AppHeader />

  <main class="page">
    <h1 class="large-title">Categorias</h1>

    <section class="card">
      <h2>Nova categoria</h2>
      <form class="inline-form" novalidate @submit.prevent="create">
        <label class="grow">
          Nome
          <input v-model="newName" type="text" maxlength="50" required placeholder="Ex.: Ginásio" />
        </label>
        <button type="submit" :disabled="creating">{{ creating ? 'A criar…' : 'Criar' }}</button>
      </form>
      <p v-if="createError" class="error">{{ createError }}</p>
    </section>

    <section class="card">
      <h2>As minhas categorias</h2>

      <p v-if="loadError" class="error">{{ loadError }}</p>
      <p v-else-if="!categories.length" class="muted">Ainda não tem categorias.</p>

      <ul v-else class="category-list">
        <li v-for="category in categories" :key="category.id">
          <form v-if="editingId === category.id" class="inline-form" novalidate @submit.prevent="saveEdit(category)">
            <label class="grow">
              <span class="visually-hidden">Nome da categoria</span>
              <input v-model="editingName" type="text" maxlength="50" required />
            </label>
            <button type="submit">Guardar</button>
            <button type="button" class="secondary" @click="editingId = null">Cancelar</button>
            <p v-if="editError" class="error full">{{ editError }}</p>
          </form>

          <template v-else>
            <div class="expense-info">
              <strong>{{ category.name }}</strong>
              <span class="muted">
                {{ category.expenses_count }} {{ category.expenses_count === 1 ? 'despesa' : 'despesas' }}
              </span>
            </div>
            <div class="expense-actions">
              <button type="button" class="link" @click="startEditing(category)">Renomear</button>
              <button type="button" class="link danger" @click="remove(category)">Eliminar</button>
            </div>
          </template>
        </li>
      </ul>
    </section>
  </main>
</template>
