
<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { register } from '../auth'
import { api, parseError } from '../api'
import { parseCampusEmail } from '../format'

const route = useRoute()
const router = useRouter()
const meta = ref(null)
const form = reactive({
  name: '',
  email: '',
  password: '',
  prodi: '',
  whatsapp: '',
  angkatan: ''
})
const errors = ref({})
const error = ref('')
const loading = ref(false)

onMounted(async () => {
  try {
    meta.value = (await api.get('/meta')).data
  } catch {
    // Petunjuk format tidak tampil, validasi server tetap berjalan.
  }
})

const format = computed(() => meta.value?.email_format)
const detected = computed(() => (
  form.email ? parseCampusEmail(form.email, format.value) : null
))
const showEmailWarning = computed(() => (
  form.email.includes('@') && format.value && !detected.value
))

async function submit() {
  error.value = ''
  errors.value = {}
  loading.value = true

  try {
    await register({
      ...form,
      angkatan: form.angkatan || null
    })

    const target = typeof route.query.redirect === 'string' &&
      route.query.redirect.startsWith('/')
      ? route.query.redirect
      : '/'

    router.replace(target)
  } catch (e) {
    const p = parseError(e)
    errors.value = p.fields
    error.value = Object.keys(p.fields).length ? '' : p.message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="container page">
    <div class="register-card card card-pad stack">
      <div class="intro">
        <h1 class="h">Daftar Akun</h1>
        <p class="muted">
          Satu akun bisa dipakai untuk menjual sekaligus membeli.
        </p>
      </div>

      <form class="stack register-form" @submit.prevent="submit" novalidate>
        <div class="field">
          <label for="name">Nama lengkap</label>
          <input
            id="name"
            v-model="form.name"
            class="input"
            autocomplete="name"
            required
          />
          <span v-if="errors.name" class="field-error">{{ errors.name }}</span>
        </div>

        <div class="field">
          <label for="email">Email kampus</label>
          <input
            id="email"
            v-model="form.email"
            class="input"
            type="email"
            autocomplete="username"
            placeholder="nama.kodefakultasangkatan@domain"
            required
          />
          <span v-if="errors.email" class="field-error">{{ errors.email }}</span>

          <span
            v-else-if="detected"
            class="chip chip-ok detected"
          >
            Terdeteksi: {{ detected.faculty }}, angkatan {{ detected.angkatan }}
          </span>

          <span v-else-if="showEmailWarning" class="field-error">
            Format belum sesuai. Gunakan nama.kodefakultasAngkatan@{{ format.domain }}
          </span>
        </div>

        <div class="field">
          <label for="pw">Password (min. 8 karakter)</label>
          <input
            id="pw"
            v-model="form.password"
            class="input"
            type="password"
            autocomplete="new-password"
            minlength="8"
            required
          />
          <span v-if="errors.password" class="field-error">{{ errors.password }}</span>
        </div>

        <div class="form-grid">
          <div class="field">
            <label for="prodi">Program studi</label>
            <input
              id="prodi"
              v-model="form.prodi"
              class="input"
              placeholder="ex. Teknologi Informasi"
              required
            />
            <span v-if="errors.prodi" class="field-error">{{ errors.prodi }}</span>
          </div>

          <div class="field">
            <label for="wa">Nomor WhatsApp</label>
            <input
              id="wa"
              v-model="form.whatsapp"
              class="input"
              inputmode="tel"
              placeholder="ex. 08xxxxxxxxxx"
              required
            />
            <span v-if="errors.whatsapp" class="field-error">{{ errors.whatsapp }}</span>
          </div>
        </div>

        <div class="field">
          <label for="angkatan">
            Angkatan <span class="muted">(opsional)</span>
          </label>
          <input
            id="angkatan"
            v-model="form.angkatan"
            class="input"
            type="number"
            min="2000"
            max="2100"
            :placeholder="detected ? String(detected.angkatan) : '20xx'"
          />
          <span v-if="errors.angkatan" class="field-error">{{ errors.angkatan }}</span>
        </div>

        <p class="hint whatsapp-hint">
          Nomor WhatsApp tidak pernah ditampilkan sebagai teks; pembeli hanya melihat tombol hubungi.
        </p>

        <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>

        <button
          class="btn btn-primary btn-block submit-btn"
          type="submit"
          :disabled="loading"
        >
          {{ loading ? 'Memproses...' : 'Daftar' }}
        </button>
      </form>

      <p class="small muted login-text">
        Sudah punya akun?
        <router-link :to="{ path: '/login', query: route.query }">Masuk</router-link>
      </p>
    </div>
  </div>
</template>

<style scoped>
.register-card {
  width: 100%;
  max-width: 560px;
  margin-left: auto;
  margin-right: auto;
  min-width: 0;
}

.intro {
  min-width: 0;
}

.h {
  font-size: 1.7rem;
  font-weight: 800;
  margin-bottom: 6px;
  line-height: 1.3;
}

.register-form {
  min-width: 0;
}

.register-form .field {
  min-width: 0;
}

.register-form .input {
  width: 100%;
  min-width: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  min-width: 0;
}

.detected {
  justify-self: start;
  max-width: 100%;
  white-space: normal;
  overflow-wrap: anywhere;
}

.field-error,
.hint {
  display: block;
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.whatsapp-hint {
  margin-top: 0;
}

.submit-btn {
  width: 100%;
}

.login-text {
  text-align: center;
  overflow-wrap: anywhere;
}

@media (max-width: 760px) {
  .register-card {
    max-width: 500px;
  }

  .h {
    font-size: 1.55rem;
  }
}

@media (max-width: 520px) {
  .register-card {
    padding: 20px 17px;
  }

  .form-grid {
    grid-template-columns: 1fr;
    gap: 14px;
  }

  .h {
    font-size: 1.5rem;
  }
}

@media (max-width: 360px) {
  .register-card {
    padding: 17px 14px;
  }

  .h {
    font-size: 1.4rem;
  }
}
</style>
