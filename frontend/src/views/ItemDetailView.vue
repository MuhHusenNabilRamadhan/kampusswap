
<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import ChatbotPanel from '../components/ChatbotPanel.vue'
import ReportModal from '../components/ReportModal.vue'
import { api, parseError } from '../api'
import { rupiah, daysLeft, dateID, categoryIcon } from '../format'
import { openWhatsapp } from '../whatsapp'

const props = defineProps({ id: { type: String, required: true } })

const item = ref(null)
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const notice = ref('')
const active = ref(0)
const showReport = ref(false)
const waBusy = ref(false)

const images = computed(() => item.value?.images || [])
const remaining = computed(() => daysLeft(item.value?.expires_at))
const categorySlug = computed(() =>
  meta.value?.categories?.find((c) => c.id === item.value?.category_id)?.slug
)

async function load() {
  loading.value = true
  error.value = ''
  active.value = 0

  try {
    const [it, m] = await Promise.all([
      api.get(`/items/${props.id}`),
      meta.value ? Promise.resolve({ data: meta.value }) : api.get('/meta'),
    ])

    item.value = it.data.data
    meta.value = m.data
  } catch (e) {
    error.value = e.response?.status === 404
      ? 'Barang tidak ditemukan atau masa tayangnya sudah habis.'
      : parseError(e).message
  } finally {
    loading.value = false
  }
}

async function contact() {
  notice.value = ''
  waBusy.value = true

  try {
    await openWhatsapp(item.value.id)
  } catch (e) {
    notice.value = parseError(e).message
  } finally {
    waBusy.value = false
  }
}

async function toggleWishlist() {
  try {
    if (item.value.wishlisted) {
      await api.delete(`/wishlist/${item.value.id}`)
    } else {
      await api.post('/wishlist', { item_id: item.value.id })
    }

    item.value.wishlisted = !item.value.wishlisted
  } catch (e) {
    notice.value = parseError(e).message
  }
}

function reported(data) {
  showReport.value = false
  notice.value = data.message

  if (data.warning) item.value.warning = true
}

onMounted(load)
watch(() => props.id, load)
</script>

<template>
  <div class="container page">
    <!-- Kembali -->
    <router-link to="/" class="back small">
      <AppIcon name="arrow-right" :size="14" class="back-icon" />
      Kembali ke katalog
    </router-link>

    <!-- Loading -->
    <div
      v-if="loading"
      class="spinner"
      role="status"
      aria-label="Memuat"
    ></div>

    <!-- Error -->
    <div v-else-if="error" class="empty card error-card">
      <AppIcon name="alert" :size="36" />
      <h3>{{ error }}</h3>
      <router-link to="/" class="btn btn-primary home-btn">
        Ke beranda
      </router-link>
    </div>

    <template v-else-if="item">
      <!-- Notifikasi -->
      <p v-if="notice" class="alert alert-info notice" role="status">
        {{ notice }}
      </p>

      <!-- Tanda bahaya -->
      <div v-if="item.warning" class="alert alert-warn danger-banner" role="alert">
        <AppIcon name="alert" :size="22" />
        <div>
          <strong>Tanda bahaya</strong>
          <p class="small">
            Beberapa pengguna melaporkan postingan ini. Berhati-hatilah,
            cek barang sebelum membayar, dan jangan transfer di muka.
          </p>
        </div>
      </div>

      <!-- Informasi utama -->
      <div class="layout">
        <!-- Galeri -->
        <div class="gallery">
          <div class="main card">
            <img
              v-if="images[active]"
              :src="images[active].url"
              :alt="item.title"
            />

            <span v-else class="placeholder">
              <AppIcon :name="categoryIcon(categorySlug)" :size="64" />
            </span>
          </div>

          <div v-if="images.length > 1" class="thumbs">
            <button
              v-for="(im, i) in images"
              :key="im.id"
              type="button"
              class="thumb"
              :class="{ on: i === active }"
              :aria-label="`Foto ${i + 1}`"
              @click="active = i"
            >
              <img :src="im.url" alt="" />
            </button>
          </div>
        </div>

        <!-- Informasi barang -->
        <div class="info stack">
          <div class="chips-row">
            <span class="chip">{{ item.category }}</span>

            <span
              class="chip"
              :class="item.status === 'reserved' ? 'chip-warn' : 'chip-ok'"
            >
              {{ item.status_label }}
            </span>

            <span v-if="item.is_owner" class="chip chip-gray">
              Postingan Anda
            </span>
          </div>

          <h1 class="title">{{ item.title }}</h1>

          <p class="price">{{ rupiah(item.price) }}</p>

          <p class="hint">
            Harga kasar dari penjual
            ({{ item.negotiable ? 'bisa nego' : 'harga pas' }}).
            Harga final disepakati langsung lewat WhatsApp.
          </p>

          <!-- Tombol tindakan -->
          <div class="actions">
            <template v-if="!item.is_owner">
              <button
                class="btn btn-wa"
                type="button"
                :disabled="waBusy"
                @click="contact"
              >
                <AppIcon name="chat" :size="18" />
                {{ waBusy ? 'Membuka...' : 'Hubungi via WhatsApp' }}
              </button>

              <button
                class="btn btn-outline"
                type="button"
                :aria-pressed="item.wishlisted"
                @click="toggleWishlist"
              >
                <AppIcon name="heart" :size="18" />
                {{ item.wishlisted ? 'Di wishlist' : 'Simpan' }}
              </button>
            </template>

            <router-link
              v-else
              :to="`/sell/${item.id}`"
              class="btn btn-primary"
            >
              <AppIcon name="edit" :size="18" />
              Ubah postingan
            </router-link>

            <button
              v-if="!item.is_owner"
              class="btn btn-ghost"
              type="button"
              @click="showReport = true"
            >
              <AppIcon name="flag" :size="18" />
              Laporkan
            </button>
          </div>

          <!-- Detail barang -->
          <dl class="facts card">
            <div>
              <dt>Kondisi</dt>
              <dd>{{ item.condition_label }}</dd>
            </div>

            <div>
              <dt>Kelengkapan</dt>
              <dd>{{ item.completeness }}</dd>
            </div>

            <div v-if="item.prodi">
              <dt>Prodi / mata kuliah</dt>
              <dd>{{ item.prodi }}</dd>
            </div>

            <div>
              <dt>Titik COD</dt>
              <dd>
                <AppIcon name="pin" :size="15" />
                {{ item.cod_point }}
              </dd>
            </div>

            <div>
              <dt>Masa tayang</dt>
              <dd>
                <template v-if="item.is_expired">
                  Sudah berakhir ({{ dateID(item.expires_at) }})
                </template>
                <template v-else>
                  Sampai {{ dateID(item.expires_at) }}
                  ({{ remaining }} hari lagi)
                </template>
              </dd>
            </div>
          </dl>

          <!-- Penjual -->
          <div class="seller card">
            <span class="avatar">
              {{ item.seller?.name?.slice(0, 1).toUpperCase() }}
            </span>

            <div class="seller-info">
              <strong>{{ item.seller?.name }}</strong>

              <p class="small muted">
                {{ item.seller?.prodi }}
                <span v-if="item.seller?.angkatan">
                  · Angkatan {{ item.seller.angkatan }}
                </span>
              </p>

              <p
                v-if="item.seller?.reports_received"
                class="small warn-text"
              >
                <AppIcon name="alert" :size="14" />
                Pernah dilaporkan {{ item.seller.reports_received }} kali
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Deskripsi dan chatbot -->
      <div class="below">
        <section class="card card-pad stack description-card">
          <h2 class="h2">Deskripsi</h2>
          <p class="desc">{{ item.description }}</p>
        </section>

        <ChatbotPanel
          v-if="!item.is_owner"
          :item-id="item.id"
          @whatsapp="contact"
        />
      </div>
    </template>

    <!-- Modal laporan -->
    <ReportModal
      v-if="showReport"
      :item-id="item.id"
      :types="meta?.report_types || []"
      @close="showReport = false"
      @done="reported"
    />
  </div>
</template>

<style scoped>
/* Halaman */
.page {
  min-width: 0;
  padding-top: 20px;
  padding-bottom: 40px;
}

.back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
  text-decoration: none;
}

.back-icon {
  transform: rotate(180deg);
}

.error-card {
  margin-top: 16px;
}

.home-btn {
  margin-top: 12px;
}

.notice {
  margin-top: 14px;
}

/* Banner peringatan */
.danger-banner {
  display: flex;
  gap: 12px;
  align-items: flex-start;
  margin-top: 14px;
}

.danger-banner > :deep(svg) {
  flex: 0 0 auto;
}

.danger-banner p {
  line-height: 1.5;
  margin-top: 4px;
}

/* Layout utama */
.layout {
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
  gap: 28px;
  margin-top: 18px;
  align-items: start;
  min-width: 0;
}

/* Galeri */
.gallery {
  min-width: 0;
}

.main {
  width: 100%;
  aspect-ratio: 4 / 3;
  overflow: hidden;
  display: grid;
  place-items: center;
  background: var(--blue-50);
}

.main img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  background: #fff;
}

.placeholder {
  color: var(--blue-500);
  display: grid;
  place-items: center;
}

.thumbs {
  display: flex;
  gap: 10px;
  margin-top: 12px;
  flex-wrap: wrap;
}

.thumb {
  width: 74px;
  height: 74px;
  flex: 0 0 74px;
  padding: 0;
  border: 2px solid var(--line);
  border-radius: 12px;
  overflow: hidden;
  background: #fff;
  cursor: pointer;
}

.thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.thumb.on {
  border-color: var(--blue-600);
}

/* Informasi barang */
.info {
  min-width: 0;
}

.chips-row {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.title {
  font-size: 1.7rem;
  font-weight: 800;
  line-height: 1.3;
  overflow-wrap: anywhere;
}

.price {
  font-size: 2rem;
  font-weight: 900;
  color: var(--blue-600);
  overflow-wrap: anywhere;
}

.hint {
  line-height: 1.6;
}

/* Tombol tindakan */
.actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  align-items: center;
}

.actions .btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
}

/* Fakta barang */
.facts {
  padding: 6px 18px;
  margin: 0;
  min-width: 0;
}

.facts div {
  display: grid;
  grid-template-columns: 150px minmax(0, 1fr);
  gap: 10px;
  padding: 11px 0;
  border-bottom: 1px solid var(--line);
}

.facts div:last-child {
  border-bottom: 0;
}

.facts dt {
  color: var(--muted);
  font-weight: 600;
  font-size: 0.9rem;
}

.facts dd {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
  overflow-wrap: anywhere;
}

.facts dd :deep(svg) {
  flex: 0 0 auto;
}

/* Penjual */
.seller {
  display: flex;
  gap: 14px;
  align-items: center;
  padding: 14px 18px;
  min-width: 0;
}

.seller-info {
  min-width: 0;
  overflow-wrap: anywhere;
}

.avatar {
  width: 46px;
  height: 46px;
  flex: 0 0 46px;
  border-radius: 50%;
  background: var(--blue-600);
  color: #fff;
  display: grid;
  place-items: center;
  font-weight: 800;
}

.warn-text {
  color: var(--warn);
  display: flex;
  align-items: center;
  gap: 4px;
  font-weight: 600;
}

/* Bagian bawah */
.below {
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
  gap: 28px;
  margin-top: 28px;
  align-items: start;
  min-width: 0;
}

.description-card {
  min-width: 0;
}

.h2 {
  font-size: 1.15rem;
  font-weight: 800;
}

.desc {
  white-space: pre-line;
  overflow-wrap: anywhere;
  line-height: 1.7;
}

/* Laptop kecil */
@media (max-width: 1100px) {
  .layout,
  .below {
    gap: 22px;
  }

  .facts div {
    grid-template-columns: 125px minmax(0, 1fr);
  }

  .title {
    font-size: 1.55rem;
  }

  .price {
    font-size: 1.8rem;
  }
}

/* Tablet */
@media (max-width: 860px) {
  .layout,
  .below {
    grid-template-columns: 1fr;
    gap: 20px;
  }

  .gallery {
    width: 100%;
  }

  .main {
    max-height: 560px;
  }

  .info {
    gap: 12px;
  }

  .facts div {
    grid-template-columns: 150px minmax(0, 1fr);
  }

  .below {
    margin-top: 24px;
  }
}

/* Mobile */
@media (max-width: 520px) {
  .page {
    padding-top: 14px;
    padding-bottom: 28px;
  }

  .layout {
    margin-top: 14px;
    gap: 16px;
  }

  .danger-banner {
    gap: 9px;
    padding: 12px;
  }

  .danger-banner p {
    font-size: 0.8rem;
  }

  .main {
    aspect-ratio: 4 / 3;
    max-height: none;
  }

  .thumbs {
    gap: 8px;
    flex-wrap: nowrap;
    overflow-x: auto;
    padding-bottom: 4px;
    scrollbar-width: thin;
  }

  .thumb {
    width: 64px;
    height: 64px;
    flex-basis: 64px;
    flex-shrink: 0;
  }

  .info {
    gap: 11px;
  }

  .chips-row {
    gap: 6px;
  }

  .title {
    font-size: 1.35rem;
  }

  .price {
    font-size: 1.6rem;
  }

  .hint {
    font-size: 0.85rem;
  }

  .actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  .actions .btn {
    width: 100%;
    min-width: 0;
    padding: 10px 8px;
    font-size: 0.82rem;
    white-space: normal;
    text-align: center;
  }

  .actions .btn-wa {
    grid-column: 1 / -1;
  }

  .facts {
    padding: 5px 13px;
  }

  .facts div {
    grid-template-columns: 112px minmax(0, 1fr);
    gap: 8px;
    padding: 10px 0;
  }

  .facts dt,
  .facts dd {
    font-size: 0.82rem;
  }

  .seller {
    gap: 11px;
    padding: 12px 14px;
  }

  .avatar {
    width: 42px;
    height: 42px;
    flex-basis: 42px;
  }

  .below {
    margin-top: 20px;
    gap: 16px;
  }

  .h2 {
    font-size: 1.05rem;
  }

  .desc {
    font-size: 0.88rem;
  }
}

/* Mobile kecil */
@media (max-width: 360px) {
  .title {
    font-size: 1.2rem;
  }

  .price {
    font-size: 1.45rem;
  }

  .facts {
    padding-left: 10px;
    padding-right: 10px;
  }

  .facts div {
    grid-template-columns: 100px minmax(0, 1fr);
    gap: 6px;
  }

  .facts dt,
  .facts dd {
    font-size: 0.78rem;
  }

  .actions .btn {
    font-size: 0.76rem;
  }
}
</style>
