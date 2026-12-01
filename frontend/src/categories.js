import { ref } from 'vue'
import { api } from './api'

/**
 * Categorias do utilizador, carregadas da API (GET /api/categories) e partilhadas
 * por todas as páginas. Cada utilizador cria, renomeia e elimina as suas.
 */
export const categories = ref([])

let loaded = false

export async function loadCategories({ force = false } = {}) {
  if (loaded && !force) {
    return categories.value
  }
  const response = await api('/categories')
  categories.value = response.data
  loaded = true
  return categories.value
}

/** Esquece as categorias (ao terminar sessão, para não aparecerem a outra pessoa). */
export function resetCategories() {
  categories.value = []
  loaded = false
}
