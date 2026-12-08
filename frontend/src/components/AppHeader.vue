<script setup>
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLogo from './AppLogo.vue'
import AppIcon from './AppIcon.vue'
import { auth, logout } from '../auth'

const route = useRoute()
const router = useRouter()

const q = ref(String(route.query.q || ''))
const menuOpen = ref(false)

watch(() => route.query.q, (v) => {
  q.value = String(v || '')
})

watch(() => route.fullPath, () => {
  menuOpen.value = false
})

function search() {
  router.push({
    path: '/',
    query: q.value.trim() ? { q: q.value.trim() } : {},
    hash: '#katalog'
  })
}

async function doLogout() {
  await logout()
  menuOpen.value = false
  router.push('/')
}
</script>

<template>
  <header class="header">
    <div class="container bar">

      <!-- LOGO -->
      <div class="logo-area">
        <AppLogo />
      </div>

      <!-- NAVIGASI -->
      <nav class="nav" aria-label="Navigasi utama">
        <router-link
          to="/"
          class="nav-link"
          exact-active-class="active"
        >
          Beranda
        </router-link>

        <router-link
          :to="{ path: '/', hash: '#kategori' }"
          class="nav-link"
        >
          Kategori
        </router-link>

        <router-link
          to="/sell"
          class="nav-link"
          active-class="active"
        >
          Jual Barang
        </router-link>

        <router-link
          to="/my-items"
          class="nav-link"
          active-class="active"
          v-if="auth.user"
        >
          Barang Saya
        </router-link>
      </nav>

      <!-- PENCARIAN -->
      <form
        class="search"
        role="search"
        @submit.prevent="search"
      >
        <input
          v-model="q"
          type="search"
          placeholder="Cari barang..."
          aria-label="Cari barang"
        />

        <button type="submit" aria-label="Cari">
          <AppIcon name="search" :size="18" />
        </button>
      </form>

      <!-- AKSI AKUN -->
      <div class="actions">

        <router-link
          to="/wishlist"
          class="icon-btn"
          aria-label="Wishlist"
          title="Wishlist"
        >
          <AppIcon name="heart" :size="22" />
        </router-link>

        <template v-if="auth.user">
          <div class="user">
            <button
              class="avatar"
              type="button"
              :aria-expanded="menuOpen"
              aria-label="Menu akun"
              @click="menuOpen = !menuOpen"
            >
              {{ auth.user.name.slice(0, 1).toUpperCase() }}
            </button>

            <div
              v-if="menuOpen"
              class="menu card"
              @click.stop
            >
              <div class="who">
                <strong>{{ auth.user.name }}</strong>
                <span class="small muted">{{ auth.user.prodi }}</span>
              </div>

              <router-link to="/profile" class="item">
                <AppIcon name="user" :size="17" />
                Profil saya
              </router-link>

              <router-link to="/my-items" class="item">
                <AppIcon name="tag" :size="17" />
                Barang saya
              </router-link>

              <router-link to="/wishlist" class="item">
                <AppIcon name="heart" :size="17" />
                Wishlist
              </router-link>

              <button
                class="item"
                type="button"
                @click="doLogout"
              >
                <AppIcon name="logout" :size="17" />
                Keluar
              </button>
            </div>
          </div>
        </template>

        <template v-else>
          <router-link
            to="/login"
            class="btn btn-outline btn-sm"
          >
            Masuk
          </router-link>

          <router-link
            to="/register"
            class="btn btn-primary btn-sm hide-sm"
          >
            Daftar
          </router-link>
        </template>

      </div>
    </div>
  </header>
</template>

<style scoped>
/* ==============================
   HEADER UTAMA
============================== */

.header {
  position: sticky;
  top: 0;
  z-index: 30;
  width: 100%;
  background: rgba(255, 255, 255, .97);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid var(--line);
}

/* ==============================
   CONTAINER NAVBAR
============================== */

.bar {
  width: min(calc(100% - 112px), 1410px);
  max-width: 1410px;
  min-height: 76px;
  margin: 0 auto;
  padding-top: 8px;
  padding-bottom: 8px;
  box-sizing: border-box;

  display: grid;
  grid-template-columns: auto minmax(280px, 1fr) minmax(200px, 280px) auto;
  grid-template-areas: "logo nav search actions";
  align-items: center;
  gap: 26px;
}

/* ==============================
   LOGO
============================== */

.logo-area {
  grid-area: logo;
  display: flex;
  align-items: center;
  min-width: 0;
}

/* ==============================
   NAVIGASI
============================== */

.nav {
  grid-area: nav;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 24px;
  min-width: 0;
}

.nav-link {
  position: relative;
  white-space: nowrap;
  color: var(--ink);
  font-weight: 600;
  font-size: .94rem;
  padding: 10px 0;
  border-bottom: 3px solid transparent;
  text-decoration: none !important;
  transition: color .2s;
}

.nav-link:hover {
  color: var(--blue-600);
}

.nav-link.active {
  color: var(--blue-600);
  border-bottom-color: var(--blue-600);
}

/* ==============================
   SEARCH
============================== */

.search {
  grid-area: search;
  display: flex;
  align-items: center;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;

  background: var(--blue-50);
  border: 1px solid var(--blue-100);
  border-radius: 999px;
  padding: 0 6px 0 16px;
}

.search input {
  flex: 1;
  width: 100%;
  min-width: 0;
  border: 0;
  outline: none;
  background: transparent;
  font: inherit;
  font-size: .9rem;
  padding: 11px 0;
  color: var(--ink);
}

.search input:focus {
  outline: none;
}

.search input::placeholder {
  color: var(--muted);
}

.search:focus-within {
  border-color: var(--blue-500);
  box-shadow: 0 0 0 3px var(--blue-100);
}

.search button {
  flex: none;
  border: 0;
  background: transparent;
  color: var(--blue-700);
  cursor: pointer;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
}

.search button:hover {
  background: var(--blue-100);
}

/* ==============================
   AKSI AKUN
============================== */

.actions {
  grid-area: actions;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  white-space: nowrap;
}

.icon-btn {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  color: var(--ink);
  border-radius: 50%;
  text-decoration: none;
  transition: background .2s, color .2s;
}

.icon-btn:hover {
  color: var(--blue-600);
  background: var(--blue-50);
}

/* ==============================
   AVATAR DAN MENU
============================== */

.user {
  position: relative;
}

.avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 0;
  background: var(--blue-600);
  color: #fff;
  font-weight: 800;
  font-size: 1rem;
  cursor: pointer;
  transition: background .2s;
}

.avatar:hover {
  background: var(--blue-700);
}

.menu {
  position: absolute;
  right: 0;
  top: 50px;
  width: 230px;
  max-width: calc(100vw - 28px);
  padding: 8px;
  box-shadow: var(--shadow);
  background: #fff;
  z-index: 50;
}

.who {
  display: grid;
  gap: 4px;
  padding: 8px 10px 12px;
  border-bottom: 1px solid var(--line);
  margin-bottom: 6px;
  overflow-wrap: anywhere;
}

.item {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 10px;
  border-radius: 10px;
  background: transparent;
  border: 0;
  font: inherit;
  font-size: .9rem;
  color: var(--ink);
  cursor: pointer;
  text-decoration: none !important;
  text-align: left;
  transition: background .2s, color .2s;
}

.item:hover {
  background: var(--blue-50);
  color: var(--blue-700);
}

/* ==============================
   LAPTOP STANDAR
============================== */

@media (min-width: 901px) and (max-width: 1399px) {
  .bar {
    width: calc(100% - 80px);
    gap: 18px;
    grid-template-columns: auto minmax(230px, 1fr) minmax(170px, 240px) auto;
  }

  .nav {
    gap: 18px;
  }

  .nav-link {
    font-size: .88rem;
  }
}

/* ==============================
   TABLET
============================== */

@media (max-width: 900px) {
  .bar {
    width: calc(100% - 36px);
    min-height: auto;
    padding-top: 12px;
    padding-bottom: 10px;
    gap: 12px;

    grid-template-columns: 1fr auto;
    grid-template-areas:
      "logo actions"
      "search search"
      "nav nav";
  }

  .nav {
    justify-content: flex-start;
    gap: 22px;
    overflow-x: auto;
    padding: 2px 0 5px;
    scrollbar-width: thin;
  }

  .nav-link {
    font-size: .9rem;
  }

  .search {
    max-width: none;
  }

  .actions {
    margin-left: auto;
  }
}

/* ==============================
   HP
============================== */

@media (max-width: 600px) {
  .bar {
    width: calc(100% - 28px);
    gap: 10px;
  }

  .nav {
    gap: 20px;
  }

  .nav-link {
    font-size: .85rem;
    padding: 8px 0;
  }

  .search input {
    font-size: .85rem;
    padding: 10px 0;
  }

  .actions {
    gap: 6px;
  }

  .icon-btn {
    width: 36px;
    height: 36px;
  }

  .avatar {
    width: 36px;
    height: 36px;
  }

  .menu {
    top: 44px;
  }

  .hide-sm {
    display: none;
  }
}

/* ==============================
   HP KECIL
============================== */

@media (max-width: 380px) {
  .bar {
    width: calc(100% - 22px);
  }

  .nav {
    gap: 16px;
  }

  .nav-link {
    font-size: .8rem;
  }

  .actions {
    gap: 4px;
  }

  .icon-btn {
    width: 32px;
    height: 32px;
  }
}
</style>
