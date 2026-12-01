<script setup>
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { auth, logout } from '../auth'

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
  <header class="topbar">
    <div class="topbar-inner">
      <RouterLink :to="{ name: 'home' }" class="brand" aria-label="Gastos — início">
        <span class="brand-mark" aria-hidden="true">G</span>
        <span class="brand-name">Gastos</span>
      </RouterLink>

      <nav class="segmented" aria-label="Navegação principal">
        <RouterLink :to="{ name: 'home' }">Despesas</RouterLink>
        <RouterLink :to="{ name: 'categories' }">Categorias</RouterLink>
      </nav>

      <div class="topbar-user">
        <span class="muted user-name">{{ auth.user?.name }}</span>
        <button type="button" class="secondary" :disabled="loggingOut" @click="handleLogout">Sair</button>
      </div>
    </div>
  </header>
</template>
