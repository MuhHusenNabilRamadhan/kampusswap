import axios from 'axios'

export const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api'

const TOKEN_KEY = 'kampusswap_token'

// localStorage bisa melempar error (mode privat, dll.) -> selalu dibungkus try/catch
export const tokenStore = {
  get() {
    try { return localStorage.getItem(TOKEN_KEY) } catch { return null }
  },
  set(value) {
    try {
      if (value) localStorage.setItem(TOKEN_KEY, value)
      else localStorage.removeItem(TOKEN_KEY)
    } catch { /* abaikan */ }
  },
}

export const api = axios.create({
  baseURL: API_URL,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = tokenStore.get()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

let onUnauthorized = () => {}
export const setUnauthorizedHandler = (fn) => { onUnauthorized = fn }

api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401 && tokenStore.get()) onUnauthorized()
    return Promise.reject(err)
  },
)

/** Ubah error axios menjadi { message, fields } agar mudah ditampilkan di form. */
export function parseError(err) {
  const res = err.response
  if (!res) {
    return { message: `Tidak dapat terhubung ke server. Pastikan backend berjalan di ${API_URL}`, fields: {} }
  }
  const fields = {}
  if (res.data?.errors) {
    for (const [key, val] of Object.entries(res.data.errors)) {
      fields[key.replace(/\.\d+$/, '')] = Array.isArray(val) ? val[0] : val
    }
  }
  const first = Object.values(fields)[0]
  return { message: first || res.data?.message || 'Terjadi kesalahan.', fields }
}
