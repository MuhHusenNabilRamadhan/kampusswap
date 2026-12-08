
<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import { api, parseError } from '../api'
import { rupiah, daysLeft, dateID } from '../format'

const items = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const notice = ref('')

async function load() {
  loading.value = true
  try {
    const [mine, m] = await Promise.all([api.get('/my/items'), api.get('/meta')])
    items.value = mine.data.data
    meta.value = m.data
  } catch (e) {
    error.value = parseError(e).message
  } finally {
    loading.value = false
  }
}

function replace(updated) {
  const i = items.value.findIndex((x) => x.id === updated.id)
  if (i >= 0) items.value[i] = updated
}

async function setStatus(it, status) {
  notice.value = ''
  try {
    replace((await api.patch(`/items/${it.id}/status`, { status })).data.data)
  } catch (e) {
    error.value = parseError(e).message
  }
}

async function extend(it) {
  notice.value = ''
  try {
    replace((await api.post(`/items/${it.id}/extend`)).data.data)
    notice.value = `“${it.title}” diperpanjang ${meta.value?.listing_days || 30} hari.`
  } catch (e) {
    error.value = parseError(e).message
  }
}

async function remove(it) {
  if (!window.confirm(`Hapus postingan “${it.title}”?`)) return
  try {
    await api.delete(`/items/${it.id}`)
    items.value = items.value.filter((x) => x.id !== it.id)
  } catch (e) {
    error.value = parseError(e).message
  }
}

onMounted(load)
</script>

<template>
  <div class="container page">
    <div class="top">
      <div class="heading">
        <h1 class="h">Barang Saya</h1>
        <p class="muted">Kelola status, perpanjang masa tayang, atau hapus postingan.</p>
      </div>

      <router-link to="/sell" class="btn btn-primary sell-btn">
        <AppIcon name="plus" :size="18" />
        Jual Barang
      </router-link>
    </div>

    <p v-if="error" class="alert alert-error message" role="alert">{{ error }}</p>
    <p v-if="notice" class="alert alert-ok message" role="status">{{ notice }}</p>

    <div v-if="loading" class="spinner" role="status" aria-label="Memuat"></div>

    <div v-else-if="!items.length" class="empty card">
      <AppIcon name="tag" :size="36" />
      <h3>Belum ada postingan</h3>
      <p>Posting barang pertamamu dan mahasiswa lain bisa langsung menghubungimu.</p>
    </div>

    <ul v-else class="list">
      <li
        v-for="it in items"
        :key="it.id"
        class="card item-row"
        :class="{ expired: it.is_expired }"
      >
        <router-link :to="`/items/${it.id}`" class="thumb">
          <img v-if="it.cover_url" :src="it.cover_url" :alt="it.title" />
          <AppIcon v-else name="image" :size="30" />
        </router-link>

        <div class="main">
          <div class="chips">
            <span v-if="it.is_expired" class="chip chip-gray">Kedaluwarsa</span>
            <span
              v-else
              class="chip"
              :class="it.status === 'reserved' ? 'chip-warn' : 'chip-ok'"
            >
              {{ it.status_label }}
            </span>
            <span v-if="it.warning" class="chip chip-warn">
              <AppIcon name="alert" :size="13" />
              Tanda bahaya
            </span>
          </div>

          <h3>
            <router-link :to="`/items/${it.id}`">{{ it.title }}</router-link>
          </h3>

          <p class="price">{{ rupiah(it.price) }}</p>

          <p class="small muted">
            <AppIcon name="clock" :size="14" />
            <template v-if="it.is_expired">
              Berakhir {{ dateID(it.expires_at) }}. Perpanjang agar tampil lagi.
            </template>
            <template v-else>
              Tayang sampai {{ dateID(it.expires_at) }} ({{ daysLeft(it.expires_at) }} hari lagi)
            </template>
          </p>
        </div>

        <div class="acts">
          <label v-if="!it.is_expired" class="sr-label">
            <span class="sr">Status</span>
            <select
              class="input status-select"
              :value="it.status"
              @change="setStatus(it, $event.target.value)"
            >
              <option
                v-for="s in meta?.statuses || []"
                :key="s.value"
                :value="s.value"
              >
                {{ s.label }}
              </option>
            </select>
          </label>

          <button class="btn btn-outline btn-sm" type="button" @click="extend(it)">
            <AppIcon name="refresh" :size="15" />
            Perpanjang
          </button>

          <router-link :to="`/sell/${it.id}`" class="btn btn-outline btn-sm">
            <AppIcon name="edit" :size="15" />
            Ubah
          </router-link>

          <button class="btn btn-danger btn-sm" type="button" @click="remove(it)">
            <AppIcon name="trash" :size="15" />
            Hapus
          </button>
        </div>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 14px;
  flex-wrap: wrap;
}

.heading {
  min-width: 0;
}

.h {
  font-size: 1.7rem;
  font-weight: 800;
  margin-bottom: 4px;
}

.sell-btn {
  flex-shrink: 0;
}

.message {
  margin-top: 14px;
  overflow-wrap: anywhere;
}

.list {
  list-style: none;
  padding: 0;
  margin: 18px 0 0;
  display: grid;
  gap: 14px;
}

.item-row {
  display: grid;
  grid-template-columns: 110px minmax(0, 1fr) auto;
  gap: 18px;
  padding: 14px;
  align-items: center;
  min-width: 0;
}

.item-row.expired {
  background: #f8fafd;
}

.thumb {
  width: 110px;
  height: 90px;
  border-radius: 12px;
  overflow: hidden;
  background: var(--blue-50);
  display: grid;
  place-items: center;
  color: var(--blue-500);
  flex-shrink: 0;
}

.thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.main {
  min-width: 0;
}

.chips {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  margin-bottom: 4px;
}

h3 {
  font-size: 1.02rem;
  overflow-wrap: anywhere;
}

h3 a {
  color: var(--ink);
}

.price {
  font-weight: 800;
  color: var(--blue-600);
  overflow-wrap: anywhere;
}

.small {
  display: flex;
  align-items: flex-start;
  gap: 6px;
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.small :deep(svg) {
  flex-shrink: 0;
  margin-top: 2px;
}

.acts {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  justify-content: flex-end;
  align-items: center;
  max-width: 330px;
  min-width: 0;
}

.acts .btn {
  white-space: nowrap;
}

.status-select {
  padding: 6px 10px;
  width: auto;
  max-width: 100%;
}

.sr {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
}

.empty {
  margin-top: 18px;
  text-align: center;
  padding: 36px 20px;
}

.empty h3 {
  margin-top: 10px;
}

.empty p {
  max-width: 440px;
  margin: 6px auto 0;
  color: var(--muted);
}

@media (max-width: 1100px) {
  .item-row {
    grid-template-columns: 100px minmax(0, 1fr);
    gap: 14px;
  }

  .thumb {
    width: 100px;
    height: 84px;
  }

  .acts {
    grid-column: 1 / -1;
    max-width: none;
    justify-content: flex-start;
    padding-top: 4px;
    border-top: 1px solid var(--line);
  }
}

@media (max-width: 760px) {
  .top {
    align-items: center;
  }

  .h {
    font-size: 1.55rem;
  }

  .item-row {
    grid-template-columns: 90px minmax(0, 1fr);
    gap: 12px;
    padding: 12px;
  }

  .thumb {
    width: 90px;
    height: 76px;
  }

  .acts {
    gap: 8px;
  }

  .acts .btn,
  .status-select {
    font-size: 0.85rem;
  }
}

@media (max-width: 520px) {
  .top {
    align-items: stretch;
    flex-direction: column;
  }

  .sell-btn {
    align-self: flex-start;
  }

  .item-row {
    grid-template-columns: 76px minmax(0, 1fr);
    gap: 10px;
    padding: 11px;
  }

  .thumb {
    width: 76px;
    height: 72px;
    border-radius: 9px;
  }

  .chips {
    gap: 5px;
  }

  h3 {
    font-size: 0.95rem;
    line-height: 1.4;
  }

  .price {
    font-size: 0.95rem;
  }

  .small {
    font-size: 0.78rem;
  }

  .acts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  .acts > * {
    min-width: 0;
  }

  .acts .btn {
    justify-content: center;
    padding-left: 8px;
    padding-right: 8px;
    white-space: normal;
    text-align: center;
  }

  .sr-label {
    grid-column: 1 / -1;
  }

  .status-select {
    width: 100%;
  }
}

@media (max-width: 360px) {
  .item-row {
    grid-template-columns: 1fr;
  }

  .thumb {
    width: 100%;
    height: 150px;
  }

  .acts {
    grid-template-columns: 1fr 1fr;
  }

  .h {
    font-size: 1.4rem;
  }
}
</style>
