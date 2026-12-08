import { reactive } from 'vue'
import { api, tokenStore } from './api'

export const auth = reactive({ user: null, ready: false })

export async function initAuth() {
  if (tokenStore.get()) {
    try {
      const { data } = await api.get('/me')
      auth.user = data.user
    } catch {
      tokenStore.set(null)
      auth.user = null
    }
  }
  auth.ready = true
}

export async function login(email, password) {
  const { data } = await api.post('/login', { email, password })
  tokenStore.set(data.token)
  auth.user = data.user
}

export async function register(payload) {
  const { data } = await api.post('/register', payload)
  tokenStore.set(data.token)
  auth.user = data.user
}

export async function logout() {
  try { await api.post('/logout') } catch { /* token mungkin sudah tidak valid */ }
  clearAuth()
}

export function clearAuth() {
  tokenStore.set(null)
  auth.user = null
}
