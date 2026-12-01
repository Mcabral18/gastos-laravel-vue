<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { api } from '../api'

const route = useRoute()
const router = useRouter()

const form = reactive({
  email: typeof route.query.email === 'string' ? route.query.email : '',
  password: '',
  passwordConfirmation: '',
})
const errors = ref({})
const generalError = ref('')
const submitting = ref(false)

async function submit() {
  submitting.value = true
  errors.value = {}
  generalError.value = ''

  try {
    await api('/reset-password', {
      method: 'POST',
      body: {
        token: route.params.token,
        email: form.email,
        password: form.password,
        password_confirmation: form.passwordConfirmation,
      },
    })
    router.replace({ name: 'login', query: { reset: '1' } })
  } catch (error) {
    if (error.status === 422) {
      errors.value = error.fieldErrors
    } else if (error.status === 429) {
      generalError.value = 'Demasiadas tentativas. Aguarde um minuto e tente de novo.'
    } else {
      generalError.value = 'Não foi possível alterar a palavra-passe. Tente novamente.'
    }
  } finally {
    form.password = ''
    form.passwordConfirmation = ''
    submitting.value = false
  }
}
</script>

<template>
  <main class="card">
    <h1>Nova palavra-passe</h1>

    <form novalidate @submit.prevent="submit">
      <label>
        E-mail
        <input v-model="form.email" type="email" autocomplete="username" required />
      </label>
      <p v-if="errors.email" class="error">
        {{ errors.email[0] }}
        <RouterLink :to="{ name: 'forgot-password' }">Pedir um novo link</RouterLink>
      </p>

      <label>
        Nova palavra-passe <span class="muted">(mínimo 12 caracteres)</span>
        <input v-model="form.password" type="password" autocomplete="new-password" minlength="12" required />
      </label>
      <p v-for="message in errors.password" :key="message" class="error">{{ message }}</p>

      <label>
        Confirmar nova palavra-passe
        <input v-model="form.passwordConfirmation" type="password" autocomplete="new-password" required />
      </label>

      <p v-if="generalError" class="error">{{ generalError }}</p>

      <button type="submit" :disabled="submitting">
        {{ submitting ? 'A guardar…' : 'Guardar nova palavra-passe' }}
      </button>
    </form>
  </main>
</template>
