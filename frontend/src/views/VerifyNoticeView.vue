<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '../api'
import { auth, logout } from '../auth'

const router = useRouter()
const message = ref('')
const errorMessage = ref('')
const sending = ref(false)

async function resend() {
  sending.value = true
  message.value = ''
  errorMessage.value = ''

  try {
    await api('/email/verification-notification', { method: 'POST' })
    message.value = 'Enviámos um novo link. Consulte o seu e-mail.'
  } catch (error) {
    errorMessage.value =
      error.status === 429
        ? 'Demasiados pedidos. Aguarde um minuto e tente de novo.'
        : 'Não foi possível reenviar. Tente novamente.'
  } finally {
    sending.value = false
  }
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
  <main class="card">
    <h1>Confirme o seu e-mail</h1>
    <p>
      Enviámos um link de confirmação para <strong>{{ auth.user?.email }}</strong>.
      Clique nele para ativar a sua conta.
    </p>
    <p class="muted">O link expira em 60 minutos.</p>

    <p v-if="message" class="success">{{ message }}</p>
    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <div class="actions">
      <button type="button" :disabled="sending" @click="resend">
        {{ sending ? 'A enviar…' : 'Reenviar e-mail' }}
      </button>
      <button type="button" class="secondary" @click="handleLogout">Sair</button>
    </div>
  </main>
</template>
