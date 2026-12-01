<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { api } from '../api'
import { setUser } from '../auth'

const route = useRoute()
const router = useRouter()
const status = ref('verifying') // verifying | failed | error

onMounted(async () => {
  try {
    // O caminho desta página é o mesmo da API sem o prefixo /api,
    // incluindo a assinatura (?expires=...&signature=...) gerada pelo Laravel.
    const response = await api(route.fullPath, { method: 'POST' })
    setUser(response.data)
    router.replace({ name: 'home' })
  } catch (error) {
    status.value = error.status === 403 ? 'failed' : 'error'
  }
})
</script>

<template>
  <main class="card">
    <h1>Confirmação de e-mail</h1>

    <p v-if="status === 'verifying'">A confirmar…</p>

    <template v-else-if="status === 'failed'">
      <p class="error">Este link é inválido, expirou ou pertence a outra conta.</p>
      <p><RouterLink :to="{ name: 'verify-notice' }">Pedir um novo link</RouterLink></p>
    </template>

    <template v-else>
      <p class="error">Não foi possível confirmar agora. Tente abrir o link novamente.</p>
    </template>
  </main>
</template>
