<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '../api'

const email = ref('')
const errors = ref({})
const generalError = ref('')
const sent = ref(false)
const submitting = ref(false)

async function submit() {
  submitting.value = true
  errors.value = {}
  generalError.value = ''

  try {
    await api('/forgot-password', { method: 'POST', body: { email: email.value } })
    sent.value = true
  } catch (error) {
    if (error.status === 422) {
      errors.value = error.fieldErrors
    } else if (error.status === 429) {
      generalError.value = 'Demasiadas tentativas. Aguarde um minuto e tente de novo.'
    } else {
      generalError.value = 'Não foi possível enviar o pedido. Tente novamente.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="card">
    <h1>Recuperar palavra-passe</h1>

    <template v-if="sent">
      <!-- Mensagem igual exista ou não a conta: não revelamos quais e-mails estão registados -->
      <p>Se existir uma conta com <strong>{{ email }}</strong>, enviámos um link para criar uma nova palavra-passe.</p>
      <p class="muted">O link expira em 60 minutos. Verifique também a pasta de spam.</p>
    </template>

    <form v-else novalidate @submit.prevent="submit">
      <p class="muted">Indique o seu e-mail e enviaremos um link para criar uma nova palavra-passe.</p>

      <label>
        E-mail
        <input v-model="email" type="email" autocomplete="email" required />
      </label>
      <p v-if="errors.email" class="error">{{ errors.email[0] }}</p>

      <p v-if="generalError" class="error">{{ generalError }}</p>

      <button type="submit" :disabled="submitting">
        {{ submitting ? 'A enviar…' : 'Enviar link' }}
      </button>
    </form>

    <p class="muted"><RouterLink :to="{ name: 'login' }">Voltar ao início de sessão</RouterLink></p>
  </main>
</template>
