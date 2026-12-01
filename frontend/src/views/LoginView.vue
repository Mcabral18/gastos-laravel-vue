<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { login } from '../auth'

const route = useRoute()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const errors = ref({})
const generalError = ref('')
const submitting = ref(false)

/** Só aceita caminhos internos, para ninguém usar ?redirect=https://site-malicioso */
function safeRedirect(target) {
  const isInternalPath =
    typeof target === 'string' &&
    target.startsWith('/') &&
    !target.startsWith('//') &&
    !target.startsWith('/\\')
  return isInternalPath ? target : '/'
}

async function submit() {
  submitting.value = true
  errors.value = {}
  generalError.value = ''

  try {
    await login(form)
    router.replace(safeRedirect(route.query.redirect))
  } catch (error) {
    if (error.status === 422 || error.status === 429) {
      errors.value = error.fieldErrors
    } else {
      generalError.value = 'Não foi possível entrar. Tente novamente.'
    }
  } finally {
    form.password = ''
    submitting.value = false
  }
}
</script>

<template>
  <main class="card">
    <h1>Entrar</h1>

    <p v-if="route.query.reset" class="success">Palavra-passe alterada. Entre com a nova palavra-passe.</p>

    <form novalidate @submit.prevent="submit">
      <label>
        E-mail
        <input v-model="form.email" type="email" autocomplete="username" required />
      </label>
      <p v-if="errors.email" class="error">{{ errors.email[0] }}</p>

      <label>
        Palavra-passe
        <input v-model="form.password" type="password" autocomplete="current-password" required />
      </label>
      <p v-if="errors.password" class="error">{{ errors.password[0] }}</p>

      <p v-if="generalError" class="error">{{ generalError }}</p>

      <button type="submit" :disabled="submitting">
        {{ submitting ? 'A entrar…' : 'Entrar' }}
      </button>
    </form>

    <p class="muted"><RouterLink :to="{ name: 'forgot-password' }">Esqueceu-se da palavra-passe?</RouterLink></p>
    <p class="muted">Ainda não tem conta? <RouterLink :to="{ name: 'register' }">Criar conta</RouterLink></p>
  </main>
</template>
