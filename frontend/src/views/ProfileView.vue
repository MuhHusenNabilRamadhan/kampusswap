
<script setup>
import { reactive, ref } from 'vue'
import { api, parseError } from '../api'
import { auth } from '../auth'

const u = auth.user
const form = reactive({
  name: u.name,
  prodi: u.prodi || '',
  whatsapp: u.whatsapp || '',
  angkatan: u.angkatan || ''
})
const errors = ref({})
const error = ref('')
const ok = ref('')
const saving = ref(false)

async function submit() {
  error.value = ''
  ok.value = ''
  errors.value = {}
  saving.value = true

  try {
    const { data } = await api.put('/profile', {
      ...form,
      angkatan: form.angkatan || null
    })

    auth.user = data.user
    form.whatsapp = data.user.whatsapp
    ok.value = 'Profil berhasil diperbarui.'
  } catch (e) {
    const p = parseError(e)
    errors.value = p.fields
    error.value = Object.keys(p.fields).length ? '' : p.message
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="container page">
    <div class="profile-card card card-pad stack">
      <h1 class="h">Profil Saya</h1>

      <dl class="ro">
        <div>
          <dt>Email</dt>
          <dd>{{ auth.user.email }}</dd>
        </div>

        <div v-if="auth.user.fakultas_name">
          <dt>Fakultas</dt>
          <dd>{{ auth.user.fakultas_name }}</dd>
        </div>

        <div>
          <dt>Dilaporkan</dt>
          <dd>{{ auth.user.reports_received }} kali (tidak ikut reset)</dd>
        </div>
      </dl>

      <form class="stack profile-form" @submit.prevent="submit" novalidate>
        <div class="field">
          <label for="name">Nama</label>
          <input id="name" v-model="form.name" class="input" required />
          <span v-if="errors.name" class="field-error">{{ errors.name }}</span>
        </div>

        <div class="field">
          <label for="prodi">Program studi</label>
          <input id="prodi" v-model="form.prodi" class="input" required />
          <span v-if="errors.prodi" class="field-error">{{ errors.prodi }}</span>
        </div>

        <div class="field">
          <label for="wa">Nomor WhatsApp</label>
          <input
            id="wa"
            v-model="form.whatsapp"
            class="input"
            inputmode="tel"
            required
          />
          <span v-if="errors.whatsapp" class="field-error">{{ errors.whatsapp }}</span>
          <span class="hint">
            Hanya dipakai untuk tombol hubungi; tidak ditampilkan sebagai teks.
          </span>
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
          />
          <span v-if="errors.angkatan" class="field-error">{{ errors.angkatan }}</span>
        </div>

        <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
        <p v-if="ok" class="alert alert-ok" role="status">{{ ok }}</p>

        <button
          class="btn btn-primary save-btn"
          type="submit"
          :disabled="saving"
        >
          {{ saving ? 'Menyimpan...' : 'Simpan profil' }}
        </button>
      </form>
    </div>
  </div>
</template>

<style scoped>
.profile-card {
  width: 100%;
  max-width: 520px;
  margin-left: auto;
  margin-right: auto;
  min-width: 0;
}

.h {
  font-size: 1.7rem;
  font-weight: 800;
  line-height: 1.3;
}

.ro {
  margin: 0;
  display: grid;
  gap: 10px;
  background: var(--blue-50);
  border-radius: 12px;
  padding: 16px;
  min-width: 0;
}

.ro div {
  display: grid;
  grid-template-columns: 110px minmax(0, 1fr);
  gap: 8px;
  align-items: start;
}

.ro dt {
  color: var(--muted);
  font-weight: 600;
  font-size: 0.9rem;
}

.ro dd {
  margin: 0;
  overflow-wrap: anywhere;
  min-width: 0;
}

.profile-form {
  min-width: 0;
}

.profile-form .field {
  min-width: 0;
}

.profile-form .input {
  width: 100%;
  min-width: 0;
}

.profile-form .hint,
.profile-form .field-error {
  display: block;
  overflow-wrap: anywhere;
  line-height: 1.5;
}

.save-btn {
  width: 100%;
}

@media (max-width: 760px) {
  .profile-card {
    max-width: 480px;
  }

  .h {
    font-size: 1.55rem;
  }

  .ro {
    padding: 14px;
  }
}

@media (max-width: 520px) {
  .profile-card {
    padding: 20px 17px;
  }

  .ro {
    gap: 12px;
    padding: 13px;
  }

  .ro div {
    grid-template-columns: 95px minmax(0, 1fr);
    gap: 7px;
  }

  .ro dt {
    font-size: 0.85rem;
  }
}

@media (max-width: 360px) {
  .profile-card {
    padding: 17px 14px;
  }

  .h {
    font-size: 1.4rem;
  }

  .ro div {
    grid-template-columns: 1fr;
    gap: 3px;
  }
}
</style>
