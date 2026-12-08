import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import { setUnauthorizedHandler } from './api'
import { clearAuth } from './auth'
import './styles.css'

// Token kedaluwarsa / tidak valid -> bersihkan sesi lalu arahkan ke halaman login.
setUnauthorizedHandler(() => {
  clearAuth()
  if (router.currentRoute.value.meta.auth) {
    router.push({ path: '/login', query: { redirect: router.currentRoute.value.fullPath, need: '1' } })
  }
})

createApp(App).use(router).mount('#app')
