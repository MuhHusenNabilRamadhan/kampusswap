import { createRouter, createWebHistory } from 'vue-router'
import { auth, initAuth } from './auth'

const routes = [
  { path: '/', name: 'home', component: () => import('./views/HomeView.vue') },
  { path: '/login', name: 'login', component: () => import('./views/LoginView.vue'), meta: { guestOnly: true } },
  { path: '/register', name: 'register', component: () => import('./views/RegisterView.vue'), meta: { guestOnly: true } },
  { path: '/items/:id', name: 'item', component: () => import('./views/ItemDetailView.vue'), props: true, meta: { auth: true } },
  { path: '/sell', name: 'sell', component: () => import('./views/SellView.vue'), meta: { auth: true } },
  { path: '/sell/:id', name: 'sell-edit', component: () => import('./views/SellView.vue'), props: true, meta: { auth: true } },
  { path: '/my-items', name: 'my-items', component: () => import('./views/MyItemsView.vue'), meta: { auth: true } },
  { path: '/wishlist', name: 'wishlist', component: () => import('./views/WishlistView.vue'), meta: { auth: true } },
  { path: '/profile', name: 'profile', component: () => import('./views/ProfileView.vue'), meta: { auth: true } },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  if (!auth.ready) await initAuth()
  if (to.meta.auth && !auth.user) {
    return { path: '/login', query: { redirect: to.fullPath, need: '1' } }
  }
  if (to.meta.guestOnly && auth.user) return '/'
})

export default router
