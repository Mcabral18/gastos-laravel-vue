import './assets/main.css'

import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import { onUnauthorized } from './api'
import { clearUser } from './auth'

// Se a sessão expirar durante a utilização, a API responde 401: limpamos o utilizador e vamos para o login.
onUnauthorized(() => {
  clearUser()
  const current = router.currentRoute.value
  if (current.meta.requiresAuth) {
    router.push({ name: 'login', query: { redirect: current.fullPath } })
  }
})

const app = createApp(App)

app.use(router)

app.mount('#app')
