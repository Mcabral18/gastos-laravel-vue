<script setup>
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { auth, logout } from '../auth'

defineProps({
  title: { type: String, required: true },
})

const router = useRouter()
const loggingOut = ref(false)

async function handleLogout() {
  loggingOut.value = true
  try {
    await logout()
  } finally {
    router.replace({ name: 'login' })
  }
}
</script>

<template>
  <header class="page-header">
    <div>
      <h1>{{ title }}</h1>
      <nav class="main-nav" aria-label="Navegação principal">
        <RouterLink :to="{ name: 'home' }">Despesas</RouterLink>
        <RouterLink :to="{ name: 'categories' }">Categorias</RouterLink>
        <span class="muted">· {{ auth.user?.name }}</span>
      </nav>
    </div>
    <button type="button" class="secondary" :disabled="loggingOut" @click="handleLogout">Sair</button>
  </header>
</template>
