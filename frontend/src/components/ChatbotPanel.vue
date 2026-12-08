
<script setup>
import { nextTick, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { api, parseError } from '../api'

const props = defineProps({ itemId: { type: [Number, String], required: true } })
const emit = defineEmits(['whatsapp'])

const suggestions = ['Masih ada?', 'Bisa nego?', 'Kondisinya gimana?', 'Kelengkapannya apa saja?', 'COD di mana?']
const messages = ref([{ from: 'bot', text: 'Halo! Saya asisten KampusSwap. Tanyakan soal harga, kondisi, kelengkapan, atau titik COD barang ini. Saya hanya menjawab dari data yang diisi penjual.' }])
const input = ref('')
const sending = ref(false)
const box = ref(null)

async function scrollDown() {
  await nextTick()
  if (box.value) box.value.scrollTop = box.value.scrollHeight
}

async function ask(text) {
  const message = (text ?? input.value).trim()
  if (!message || sending.value) return

  messages.value.push({ from: 'me', text: message })
  input.value = ''
  sending.value = true
  scrollDown()

  try {
    const { data } = await api.post(`/items/${props.itemId}/chatbot`, { message })
    messages.value.push({ from: 'bot', text: data.answer, fallback: data.fallback })
  } catch (e) {
    messages.value.push({ from: 'bot', text: parseError(e).message, fallback: true })
  } finally {
    sending.value = false
    scrollDown()
  }
}
</script>

<template>
  <section class="card bot" aria-label="Asisten chatbot">
    <header class="head">
      <span class="ico"><AppIcon name="bot" :size="20" /></span>
      <div class="head-info">
        <strong>Tanya Asisten</strong>
        <span class="small muted">Jawaban otomatis dari data penjual</span>
      </div>
    </header>

    <div ref="box" class="log" aria-live="polite">
      <div v-for="(m, i) in messages" :key="i" class="msg" :class="m.from">
        <p>{{ m.text }}</p>
        <button
          v-if="m.fallback"
          type="button"
          class="btn btn-wa btn-sm"
          @click="emit('whatsapp')"
        >
          <AppIcon name="chat" :size="16" />
          Tanya penjual via WhatsApp
        </button>
      </div>

      <div v-if="sending" class="msg bot">
        <p class="muted">Mengetik...</p>
      </div>
    </div>

    <div class="chips">
      <button
        v-for="s in suggestions"
        :key="s"
        type="button"
        class="chip"
        @click="ask(s)"
      >
        {{ s }}
      </button>
    </div>

    <form class="compose" @submit.prevent="ask()">
      <input
        v-model="input"
        class="input"
        type="text"
        maxlength="300"
        placeholder="Tulis pertanyaan..."
        aria-label="Pertanyaan untuk chatbot"
      />
      <button
        class="btn btn-primary send-btn"
        type="submit"
        :disabled="sending || !input.trim()"
        aria-label="Kirim"
      >
        <AppIcon name="send" :size="18" />
      </button>
    </form>
  </section>
</template>

<style scoped>
.bot {
  display: flex;
  flex-direction: column;
  width: 100%;
  min-width: 0;
  overflow: hidden;
}

/* Header */
.head {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 18px;
  background: var(--blue-50);
  border-bottom: 1px solid var(--line);
}

.head-info {
  display: grid;
  gap: 3px;
  min-width: 0;
  line-height: 1.25;
}

.head-info strong {
  font-size: 0.95rem;
}

.ico {
  width: 38px;
  height: 38px;
  flex: 0 0 38px;
  border-radius: 50%;
  background: var(--blue-600);
  color: #fff;
  display: grid;
  place-items: center;
}

/* Area percakapan */
.log {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-height: 340px;
  min-height: 180px;
  overflow-y: auto;
  overscroll-behavior: contain;
  scrollbar-width: thin;
}

.msg {
  flex: none;
  max-width: 88%;
  min-width: 0;
  display: grid;
  gap: 8px;
  justify-items: start;
}

.msg p {
  margin: 0;
  padding: 10px 14px;
  border-radius: 14px;
  font-size: 0.92rem;
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.msg.bot p {
  background: var(--blue-50);
  border-top-left-radius: 4px;
}

.msg.me {
  align-self: flex-end;
  justify-items: end;
}

.msg.me p {
  background: var(--blue-600);
  color: #fff;
  border-top-right-radius: 4px;
}

/* Saran pertanyaan */
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 0 18px 12px;
}

.chip {
  max-width: 100%;
  padding: 7px 12px;
  border: 1px solid var(--line);
  border-radius: 20px;
  background: #fff;
  color: var(--text);
  font-size: 0.82rem;
  cursor: pointer;
  transition: background 0.2s, border-color 0.2s;
}

.chip:hover {
  background: var(--blue-50);
  border-color: var(--blue-600);
}

/* Input pesan */
.compose {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 18px 16px;
  border-top: 1px solid var(--line);
}

.compose .input {
  flex: 1;
  min-width: 0;
}

.send-btn {
  flex: 0 0 44px;
  width: 44px;
  height: 44px;
  display: grid;
  place-items: center;
  padding: 0;
}

/* Laptop kecil */
@media (max-width: 1100px) {
  .log {
    max-height: 320px;
  }

  .msg {
    max-width: 92%;
  }
}

/* Tablet */
@media (max-width: 760px) {
  .head {
    padding: 13px 16px;
  }

  .log {
    padding: 14px 16px;
    max-height: 300px;
  }

  .chips {
    padding: 0 16px 12px;
  }

  .compose {
    padding: 12px 16px 14px;
  }
}

/* Mobile */
@media (max-width: 520px) {
  .head {
    gap: 10px;
    padding: 12px 14px;
  }

  .ico {
    width: 36px;
    height: 36px;
    flex-basis: 36px;
  }

  .log {
    min-height: 160px;
    max-height: 280px;
    padding: 12px 14px;
    gap: 9px;
  }

  .msg {
    max-width: 94%;
  }

  .msg p {
    padding: 9px 12px;
    font-size: 0.88rem;
  }

  .chips {
    gap: 7px;
    padding: 0 14px 12px;
  }

  .chip {
    padding: 7px 10px;
    font-size: 0.78rem;
  }

  .compose {
    gap: 7px;
    padding: 10px 14px 12px;
  }

  .send-btn {
    flex-basis: 42px;
    width: 42px;
    height: 42px;
  }
}

/* Mobile sangat kecil */
@media (max-width: 380px) {
  .msg {
    max-width: 100%;
  }

  .chip {
    font-size: 0.75rem;
    padding: 6px 9px;
  }
}
</style>
