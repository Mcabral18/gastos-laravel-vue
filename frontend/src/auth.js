import { reactive, readonly } from 'vue'
import { api, ApiError } from './api'
import { resetCategories } from './categories'

/**
 * Estado de autenticação da aplicação.
 * Só guardamos os dados públicos do utilizador em memória — nada em localStorage.
 */
const state = reactive({
  user: null,
  loaded: false,
})

export const auth = readonly(state)

let loadingPromise = null

/** Pergunta à API quem tem sessão iniciada (uma vez); devolve o utilizador ou null. */
export function loadUser() {
  if (state.loaded) {
    return Promise.resolve(state.user)
  }

  loadingPromise ??= api('/user')
    .then((response) => {
      state.user = response.data
      state.loaded = true
    })
    .catch((error) => {
      if (!(error instanceof ApiError) || error.status !== 401) {
        throw error
      }
      state.user = null
      state.loaded = true
    })
    .finally(() => {
      loadingPromise = null
    })
    .then(() => state.user)

  return loadingPromise
}

export async function login({ email, password }) {
  const response = await api('/login', { method: 'POST', body: { email, password } })
  state.user = response.data
  state.loaded = true
}

export async function register({ name, email, password, passwordConfirmation }) {
  const response = await api('/register', {
    method: 'POST',
    body: { name, email, password, password_confirmation: passwordConfirmation },
  })
  state.user = response.data
  state.loaded = true
}

export async function logout() {
  try {
    await api('/logout', { method: 'POST' })
  } finally {
    clearUser()
  }
}

/** Atualiza os dados do utilizador (ex.: depois de confirmar o e-mail). */
export function setUser(user) {
  state.user = user
  state.loaded = true
}

/** Esquece o utilizador localmente (ex.: quando a API responde 401). */
export function clearUser() {
  state.user = null
  state.loaded = true
  resetCategories()
}
