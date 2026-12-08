
<script setup>
import { ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { api, parseError } from '../api'

const props = defineProps({
  itemId: { type: [Number, String], required: true },
  types: { type: Array, default: () => [] },
})

const emit = defineEmits(['close', 'done'])

const type = ref('')
const note = ref('')
const error = ref('')
const sending = ref(false)

async function submit() {
  error.value = ''

  if (!type.value) {
    error.value = 'Pilih jenis laporan terlebih dahulu.'
    return
  }

  sending.value = true

  try {
    const { data } = await api.post(`/items/${props.itemId}/reports`, {
      type: type.value,
      note: note.value || null,
    })

    emit('done', data)
  } catch (e) {
    error.value = parseError(e).message
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <div
    class="backdrop"
    @click.self="emit('close')"
    @keydown.esc="emit('close')"
  >
    <div
      class="card dialog"
      role="dialog"
      aria-modal="true"
      aria-labelledby="rep-title"
    >
      <header class="dialog-header">
        <h3 id="rep-title">Laporkan postingan</h3>

        <button
          class="icon-btn"
          type="button"
          aria-label="Tutup"
          @click="emit('close')"
        >
          <AppIcon name="x" :size="20" />
        </button>
      </header>

      <p class="description small muted">
        Laporan membantu mahasiswa lain terhindar dari penipuan.
        Tanda bahaya muncul setelah beberapa akun berbeda melapor.
      </p>

      <form class="stack" @submit.prevent="submit">
        <fieldset class="types">
          <legend class="label">Jenis laporan</legend>

          <label
            v-for="t in types"
            :key="t.value"
            class="opt"
            :class="{ on: type === t.value }"
          >
            <input
              v-model="type"
              type="radio"
              name="type"
              :value="t.value"
            />
            <span>{{ t.label }}</span>
          </label>
        </fieldset>

        <div class="field">
          <label for="note">Keterangan (opsional)</label>
          <textarea
            id="note"
            v-model="note"
            class="input"
            maxlength="500"
            placeholder="Ceritakan singkat apa yang terjadi..."
          ></textarea>
        </div>

        <p v-if="error" class="alert alert-error" role="alert">
          {{ error }}
        </p>

        <div class="actions">
          <button
            class="btn btn-ghost"
            type="button"
            @click="emit('close')"
          >
            Batal
          </button>

          <button
            class="btn btn-primary submit-btn"
            type="submit"
            :disabled="sending"
          >
            {{ sending ? 'Mengirim...' : 'Kirim laporan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
/* Latar belakang dialog */
.backdrop {
  position: fixed;
  inset: 0;
  background: rgba(10, 47, 107, 0.45);
  display: grid;
  place-items: center;
  padding: 20px;
  z-index: 60;
  overflow-y: auto;
}

/* Dialog utama */
.dialog {
  width: 100%;
  max-width: 480px;
  min-width: 0;
  padding: 22px;
  display: grid;
  gap: 14px;
  max-height: min(92vh, 760px);
  overflow-y: auto;
  overscroll-behavior: contain;
}

/* Header */
.dialog-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.dialog-header h3 {
  min-width: 0;
  font-size: 1.15rem;
  line-height: 1.4;
}

.description {
  line-height: 1.6;
  margin: 0;
}

/* Pilihan jenis laporan */
.types {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
  display: grid;
  gap: 8px;
}

.types legend {
  margin-bottom: 10px;
}

.opt {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border: 1.5px solid var(--line);
  border-radius: 12px;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.92rem;
  line-height: 1.4;
  transition: background 0.18s, border-color 0.18s;
}

.opt:hover {
  background: var(--blue-50);
}

.opt.on {
  border-color: var(--blue-500);
  background: var(--blue-50);
}

.opt input {
  flex: 0 0 auto;
  accent-color: var(--blue-600);
}

/* Keterangan */
.field {
  display: grid;
  gap: 8px;
  min-width: 0;
}

.field textarea {
  width: 100%;
  min-height: 110px;
  resize: vertical;
  line-height: 1.5;
}

/* Tombol */
.actions {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 10px;
  margin-top: 2px;
}

.actions button {
  white-space: nowrap;
}

/* Laptop kecil dan tablet */
@media (max-width: 760px) {
  .backdrop {
    padding: 16px;
  }

  .dialog {
    max-width: 460px;
    padding: 20px;
    gap: 13px;
  }
}

/* Mobile */
@media (max-width: 520px) {
  .backdrop {
    padding: 12px;
    align-items: center;
  }

  .dialog {
    max-width: 100%;
    max-height: 90vh;
    padding: 17px;
    gap: 12px;
    border-radius: 16px;
  }

  .dialog-header h3 {
    font-size: 1.05rem;
  }

  .description {
    font-size: 0.82rem;
  }

  .opt {
    padding: 10px 12px;
    font-size: 0.85rem;
  }

  .field textarea {
    min-height: 100px;
    font-size: 0.88rem;
  }

  .actions {
    gap: 8px;
  }

  .actions button {
    flex: 1;
    justify-content: center;
    padding-left: 10px;
    padding-right: 10px;
    font-size: 0.85rem;
  }
}

/* Mobile sangat kecil */
@media (max-width: 360px) {
  .backdrop {
    padding: 8px;
  }

  .dialog {
    padding: 14px;
  }

  .actions {
    flex-direction: column-reverse;
  }

  .actions button {
    width: 100%;
    flex: none;
  }
}
</style>
