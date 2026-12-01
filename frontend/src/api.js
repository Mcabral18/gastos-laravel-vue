/**
 * Pequeno wrapper sobre o fetch nativo para falar com a API Laravel.
 *
 * Segurança:
 * - A sessão vive num cookie HttpOnly: o JavaScript nunca vê nem guarda tokens.
 * - Em pedidos que alteram dados enviamos o token CSRF (cookie XSRF-TOKEN -> header X-XSRF-TOKEN).
 */

const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS']

export class ApiError extends Error {
  constructor(status, data) {
    super(data?.message || `Erro ${status}`)
    this.status = status
    this.data = data
  }

  /** Erros de validação por campo (resposta 422), ex.: { email: ['...'] } */
  get fieldErrors() {
    return this.data?.errors ?? {}
  }
}

let unauthorizedHandler = null

/** Define o que fazer quando a API responde 401 (sessão expirou / sem sessão iniciada). */
export function onUnauthorized(handler) {
  unauthorizedHandler = handler
}

function readCookie(name) {
  const entry = document.cookie.split('; ').find((row) => row.startsWith(`${name}=`))
  return entry ? decodeURIComponent(entry.slice(name.length + 1)) : null
}

async function refreshCsrfCookie() {
  await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' })
}

export async function api(path, { method = 'GET', body, retryOnCsrfError = true } = {}) {
  method = method.toUpperCase()
  const isUnsafe = !SAFE_METHODS.includes(method)

  if (isUnsafe && !readCookie('XSRF-TOKEN')) {
    await refreshCsrfCookie()
  }

  const headers = { Accept: 'application/json' }
  if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
  }
  if (isUnsafe) {
    headers['X-XSRF-TOKEN'] = readCookie('XSRF-TOKEN') ?? ''
  }

  const response = await fetch(`/api${path}`, {
    method,
    headers,
    body: body !== undefined ? JSON.stringify(body) : undefined,
    credentials: 'same-origin',
  })

  // 419 = token CSRF expirado: pede um novo e tenta de novo UMA vez.
  if (response.status === 419 && retryOnCsrfError) {
    await refreshCsrfCookie()
    return api(path, { method, body, retryOnCsrfError: false })
  }

  const data = response.status === 204 ? null : await response.json().catch(() => null)

  if (!response.ok) {
    const error = new ApiError(response.status, data)
    if (response.status === 401 && unauthorizedHandler) {
      unauthorizedHandler(error)
    }
    throw error
  }

  return data
}
