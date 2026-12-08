
<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { login } from '../auth'
import { parseError } from '../api'

const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function submit() {
  error.value = ''
  loading.value = true

  try {
    await login(email.value, password.value)

    const target =
      typeof route.query.redirect === 'string' &&
      route.query.redirect.startsWith('/')
        ? route.query.redirect
        : '/'

    router.replace(target)
  } catch (e) {
    error.value = parseError(e).message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="container page">
    <div class="page-narrow card card-pad stack login-card">
      <div class="intro">
        <h1 class="h">Masuk</h1>
        <p class="muted">
          Masuk untuk melihat harga, menghubungi penjual, dan menyimpan wishlist.
        </p>
      </div>

      <p v-if="route.query.need" class="alert alert-info">
        Silakan masuk atau daftar dulu.
      </p>

      <form class="stack login-form" @submit.prevent="submit">
        <div class="field">
          <label for="email">Email kampus</label>
          <input
            id="email"
            v-model="email"
            class="input"
            type="email"
            autocomplete="email"
            required
          />
        </div>

        <div class="field">
          <label for="pw">Password</label>
          <input
            id="pw"
            v-model="password"
            class="input"
            type="password"
            autocomplete="current-password"
            required
          />
        </div>

        <p v-if="error" class="alert alert-error" role="alert">
          {{ error }}
        </p>

        <button
          class="btn btn-primary btn-block submit-btn"
          type="submit"
          :disabled="loading"
        >
          {{ loading ? 'Memproses...' : 'Masuk' }}
        </button>
      </form>

      <p class="small muted register-text">
        Belum punya akun?
        <router-link :to="{ path: '/register', query: route.query }">
          Daftar di sini
        </router-link>
      </p>
    </div>
  </div>
</template>

<style scoped>
/* Halaman */
.page {
  min-height: 65vh;
  display: flex;
  justify-content: center;
  align-items: center;
  padding-top: 40px;
  padding-bottom: 40px;
}

/* Kartu login */
.login-card {
  width: 100%;
  max-width: 460px;
  min-width: 0;
  gap: 20px;
}

/* Judul dan deskripsi */
.intro {
  display: grid;
  gap: 6px;
}

.h {
  font-size: 1.7rem;
  font-weight: 800;
  margin-bottom: 0;
}

.intro p {
  font-size: 0.92rem;
  line-height: 1.6;
}

/* Form */
.login-form {
  gap: 16px;
}

.field {
  display: grid;
  gap: 7px;
  min-width: 0;
}

.field label {
  font-weight: 600;
  font-size: 0.9rem;
}

.field .input {
  width: 100%;
  min-width: 0;
}

.submit-btn {
  margin-top: 2px;
}

/* Link daftar */
.register-text {
  text-align: center;
  line-height: 1.5;
}

/* Tablet */
@media (max-width: 760px) {
  .page {
    min-height: 60vh;
    padding-top: 32px;
    padding-bottom: 32px;
  }

  .login-card {
    max-width: 440px;
  }
}

/* Mobile */
@media (max-width: 520px) {
  .page {
    min-height: 60vh;
    align-items: flex-start;
    padding-top: 28px;
    padding-bottom: 28px;
  }

  .login-card {
    max-width: 100%;
    padding: 20px 17px;
    gap: 17px;
  }

  .h {
    font-size: 1.5rem;
  }

  .intro p {
    font-size: 0.85rem;
  }

  .login-form {
    gap: 14px;
  }

  .field label {
    font-size: 0.85rem;
  }

  .register-text {
    font-size: 0.8rem;
  }
}

/* Mobile kecil */
@media (max-width: 360px) {
  .page {
    padding-top: 20px;
    padding-bottom: 20px;
  }

  .login-card {
    padding: 17px 14px;
  }

  .h {
    font-size: 1.4rem;
  }
}
</style>
