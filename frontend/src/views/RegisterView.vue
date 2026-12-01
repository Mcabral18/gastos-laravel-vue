<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { register } from '../auth'

const router = useRouter()

const form = reactive({ name: '', email: '', password: '', passwordConfirmation: '' })
const errors = ref({})
const generalError = ref('')
const submitting = ref(false)

async function submit() {
  submitting.value = true
  errors.value = {}
  generalError.value = ''

  try {
    await register(form)
    router.replace({ name: 'home' })
  } catch (error) {
    if (error.status === 422) {
      errors.value = error.fieldErrors
    } else if (error.status === 429) {
      generalError.value = 'Demasiadas tentativas. Aguarde um minuto e tente de novo.'
    } else {
      generalError.value = 'Não foi possível criar a conta. Tente novamente.'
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
    <h1>Criar conta</h1>

    <form novalidate @submit.prevent="submit">
      <label>
        Nome
        <input v-model="form.name" type="text" autocomplete="name" required />
      </label>
      <p v-if="errors.name" class="error">{{ errors.name[0] }}</p>

      <label>
        E-mail
        <input v-model="form.email" type="email" autocomplete="email" required />
      </label>
      <p v-if="errors.email" class="error">{{ errors.email[0] }}</p>

      <label>
        Palavra-passe <span class="muted">(mínimo 12 caracteres)</span>
        <input v-model="form.password" type="password" autocomplete="new-password" minlength="12" required />
      </label>
      <p v-for="message in errors.password" :key="message" class="error">{{ message }}</p>

      <label>
        Confirmar palavra-passe
        <input v-model="form.passwordConfirmation" type="password" autocomplete="new-password" required />
      </label>

      <p v-if="generalError" class="error">{{ generalError }}</p>

      <button type="submit" :disabled="submitting">
        {{ submitting ? 'A criar…' : 'Criar conta' }}
      </button>
    </form>

    <p class="muted">Já tem conta? <RouterLink :to="{ name: 'login' }">Entrar</RouterLink></p>
  </main>
</template>
