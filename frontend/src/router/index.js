import { createRouter, createWebHistory } from 'vue-router'
import { loadUser } from '../auth'

/**
 * meta:
 * - requiresAuth: só para quem tem sessão iniciada
 * - requiresVerified: só para quem já confirmou o e-mail
 * - guestOnly: só para quem NÃO tem sessão iniciada (entrar, registo...)
 */
const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: () => import('../views/HomeView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      path: '/categories',
      name: 'categories',
      component: () => import('../views/CategoriesView.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('../views/LoginView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/register',
      name: 'register',
      component: () => import('../views/RegisterView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/forgot-password',
      name: 'forgot-password',
      component: () => import('../views/ForgotPasswordView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/reset-password/:token',
      name: 'reset-password',
      component: () => import('../views/ResetPasswordView.vue'),
    },
    {
      path: '/verify-email',
      name: 'verify-notice',
      component: () => import('../views/VerifyNoticeView.vue'),
      meta: { requiresAuth: true },
    },
    {
      // Mesmo caminho da API (sem /api): o link do e-mail abre esta página
      path: '/email/verify/:id/:hash',
      name: 'verify-email',
      component: () => import('../views/VerifyEmailView.vue'),
      meta: { requiresAuth: true },
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: '/',
    },
  ],
})

/**
 * Os guards são só conveniência para a interface.
 * A proteção real está no backend: sem sessão válida a API responde 401.
 */
router.beforeEach(async (to) => {
  const user = await loadUser()

  if (to.meta.requiresAuth && !user) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && user) {
    return { name: 'home' }
  }

  if (to.meta.requiresVerified && !user.email_verified_at) {
    return { name: 'verify-notice' }
  }

  if (to.name === 'verify-notice' && user.email_verified_at) {
    return { name: 'home' }
  }
})

export default router
