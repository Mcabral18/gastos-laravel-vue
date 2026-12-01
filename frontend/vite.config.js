import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

// Endereço do backend Laravel (php artisan serve)
const backendUrl = 'http://127.0.0.1:8000'

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    vue(),
    vueDevTools(),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    // O Vite repassa /api e /sanctum para o Laravel. Para o navegador, frontend
    // e API ficam na MESMA origem (localhost:5173): sem CORS e com cookies
    // SameSite=strict a funcionar normalmente.
    proxy: {
      '/api': backendUrl,
      '/sanctum': backendUrl,
    },
    headers: {
      'X-Content-Type-Options': 'nosniff',
      'X-Frame-Options': 'DENY',
      'Referrer-Policy': 'same-origin',
    },
  },
})
