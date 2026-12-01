<script setup>
import { RouterView, useRoute } from 'vue-router'

const route = useRoute()
</script>

<template>
  <!-- Páginas da aplicação (com sessão e e-mail confirmado): têm a sua própria barra superior -->
  <RouterView v-if="route.meta.requiresVerified" />

  <!-- Ecrãs de conta (entrar, registo, recuperar palavra-passe…): centrados, com a marca por cima -->
  <div v-else class="auth">
    <div class="brand">
      <span class="brand-mark" aria-hidden="true">G</span>
      <span>Gastos</span>
    </div>
    <RouterView />
  </div>
</template>
