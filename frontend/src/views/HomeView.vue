
<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import ItemCard from '../components/ItemCard.vue'
import { api, parseError } from '../api'
import { auth } from '../auth'
import { categoryIcon } from '../format'
import { IMAGES } from '../config'

const route = useRoute()
const router = useRouter()

const meta = ref(null)
const items = ref([])
const pageInfo = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)
const error = ref('')
const page = ref(1)

const filters = reactive({
  prodi: '',
  min_price: '',
  max_price: '',
  condition: '',
  negotiable: '',
  sort: 'newest'
})

const categories = computed(() => meta.value?.categories || [])

const slugById = computed(() =>
  Object.fromEntries(categories.value.map((c) => [c.id, c.slug]))
)

const activeCategory = computed(() =>
  categories.value.find(
    (c) => String(c.id) === String(route.query.category_id)
  )
)

async function loadMeta() {
  try {
    meta.value = (await api.get('/meta')).data
  } catch (e) {
    error.value = parseError(e).message
  }
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const params = {
      page: page.value,
      q: route.query.q || undefined,
      category_id: route.query.category_id || undefined,
      prodi: filters.prodi || undefined,
    }

    if (auth.user) {
      Object.assign(params, {
        condition: filters.condition || undefined,
        negotiable: filters.negotiable === '' ? undefined : filters.negotiable,
        sort: filters.sort,
      })
    }

    const { data } = await api.get('/items', { params })

    items.value = data.data
    pageInfo.value = data.meta || {
      current_page: 1,
      last_page: 1,
      total: data.data.length
    }
  } catch (e) {
    error.value = parseError(e).message
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  load()
}

function resetFilters() {
  Object.assign(filters, {
    prodi: '',
    condition: '',
    negotiable: '',
    sort: 'newest'
  })

  router.push({ path: '/', hash: '#katalog' })
  applyFilters()
}

function pickCategory(id) {
  const query = { ...route.query }

  if (id) query.category_id = id
  else delete query.category_id

  router.push({ path: '/', query, hash: '#katalog' })
}

function goPage(n) {
  page.value = n
  load()
  document.getElementById('katalog')?.scrollIntoView({ behavior: 'smooth' })
}

async function toggleWishlist(item) {
  if (!auth.user) {
    router.push({
      path: '/login',
      query: { redirect: route.fullPath, need: '1' }
    })
    return
  }

  try {
    if (item.wishlisted) {
      await api.delete(`/wishlist/${item.id}`)
    } else {
      await api.post('/wishlist', { item_id: item.id })
    }

    item.wishlisted = !item.wishlisted
  } catch (e) {
    error.value = parseError(e).message
  }
}

watch(
  () => [route.query.q, route.query.category_id, auth.user?.id],
  () => {
    page.value = 1
    load()
  }
)

onMounted(() => {
  loadMeta()
  load()
})
</script>

<template>
  <!-- HERO -->
  <section class="hero">
    <div class="container hero-grid">
      <div class="hero-text">
        <span class="pill">Sesama Mahasiswa · Hemat · Praktis</span>

        <h1>
          Barang Bekas Kampus,<br />
          <em>Lebih Mudah.</em>
        </h1>

        <p>
          Cari buku, perabot kos, dan perlengkapan kuliah dari sesama mahasiswa.
          Hubungi penjual langsung lewat WhatsApp, bertemu di titik COD kampus.
        </p>

        <div class="cta">
          <a href="#katalog" class="btn btn-primary">
            Mulai Cari Barang
            <AppIcon name="arrow-right" :size="18" />
          </a>

          <router-link to="/sell" class="btn btn-outline">
            <AppIcon name="plus" :size="18" />
            Jual Barang
          </router-link>
        </div>
      </div>

      <div class="hero-art">
        <img
          :src="IMAGES.hero"
          alt="Ilustrasi tas belanja berisi barang bekas"
          width="420"
          height="320"
        />
      </div>
    </div>
  </section>

  <main class="container home-content">
    <!-- KATEGORI -->
    <section id="kategori" class="category-section">
      <div class="section-title">
        <h2>Kategori Barang</h2>

        <button
          v-if="route.query.category_id"
          class="btn btn-ghost btn-sm"
          type="button"
          @click="pickCategory(null)"
        >
          Lihat semua
          <AppIcon name="arrow-right" :size="16" />
        </button>
      </div>

      <div class="cats">
        <button
          v-for="c in categories"
          :key="c.id"
          type="button"
          class="cat card"
          :class="{ on: String(route.query.category_id) === String(c.id) }"
          @click="pickCategory(c.id)"
        >
          <span class="cat-ico">
            <AppIcon :name="categoryIcon(c.slug)" :size="28" />
          </span>

          <span>{{ c.name }}</span>
        </button>

        <p v-if="!categories.length && !loading" class="muted small">
          Kategori belum tersedia.
        </p>
      </div>
    </section>

    <!-- KATALOG -->
    <section id="katalog" class="catalog-section">
      <div class="section-title">
        <h2>
          <template v-if="route.query.q">
            Hasil untuk “{{ route.query.q }}”
          </template>

          <template v-else-if="activeCategory">
            {{ activeCategory.name }}
          </template>

          <template v-else>
            Barang Terbaru
          </template>
        </h2>

        <span class="muted small" v-if="!loading">
          {{ pageInfo.total }} barang
        </span>
      </div>

      <form class="filters card" @submit.prevent="applyFilters">
        <div class="field">
          <label for="f-prodi">Prodi</label>
          <input
            id="f-prodi"
            v-model="filters.prodi"
            class="input"
            placeholder="Contoh Teknik Informatika"
          />
        </div>

        <template v-if="auth.user">
          <div class="field">
            <label for="f-cond">Kondisi</label>
            <select id="f-cond" v-model="filters.condition" class="input">
              <option value="">Semua</option>
              <option
                v-for="c in meta?.conditions || []"
                :key="c.value"
                :value="c.value"
              >
                {{ c.label }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="f-nego">Nego</label>
            <select id="f-nego" v-model="filters.negotiable" class="input">
              <option value="">Semua</option>
              <option value="1">Bisa nego</option>
              <option value="0">Harga pas</option>
            </select>
          </div>

          <div class="field">
            <label for="f-sort">Urutkan</label>
            <select id="f-sort" v-model="filters.sort" class="input">
              <option value="newest">Terbaru</option>
              <option value="price_asc">Harga terendah</option>
              <option value="price_desc">Harga tertinggi</option>
            </select>
          </div>
        </template>

        <div class="f-actions">
          <button class="btn btn-primary" type="submit">
            Terapkan
          </button>

          <button
            class="btn btn-ghost"
            type="button"
            @click="resetFilters"
          >
            Reset
          </button>
        </div>

        <p v-if="!auth.user" class="hint full">
          <AppIcon name="lock" :size="14" />
          Filter harga, kondisi, dan nego tersedia setelah
          <router-link to="/login">masuk</router-link>.
        </p>
      </form>

      <p v-if="error" class="alert alert-error error-message" role="alert">
        {{ error }}
      </p>

      <div
        v-if="loading"
        class="spinner"
        role="status"
        aria-label="Memuat"
      ></div>

      <div
        v-else-if="!items.length && !error"
        class="empty card"
      >
        <AppIcon name="search" :size="36" />
        <h3>Belum ada barang yang cocok</h3>
        <p>
          Coba kata kunci lain atau reset filter.
          Atau jadi yang pertama memposting!
        </p>
      </div>

      <div v-else class="grid-items">
        <ItemCard
          v-for="it in items"
          :key="it.id"
          :item="it"
          :category-slug="slugById[it.category_id]"
          @toggle-wishlist="toggleWishlist"
        />
      </div>

      <nav
        v-if="pageInfo.last_page > 1"
        class="pager"
        aria-label="Halaman"
      >
        <button
          class="btn btn-outline btn-sm"
          :disabled="page <= 1"
          @click="goPage(page - 1)"
        >
          Sebelumnya
        </button>

        <span class="small muted">
          Halaman {{ pageInfo.current_page }} dari {{ pageInfo.last_page }}
        </span>

        <button
          class="btn btn-outline btn-sm"
          :disabled="page >= pageInfo.last_page"
          @click="goPage(page + 1)"
        >
          Berikutnya
        </button>
      </nav>
    </section>

    <!-- BANNER -->
    <section class="banner">
      <div class="banner-ico">
        <AppIcon name="shield" :size="46" />
      </div>

      <div class="banner-text">
        <h3>Transaksi Aman di Titik COD Kampus</h3>
        <p>
          Nego dan kesepakatan lewat WhatsApp, bertemu di titik temu resmi.
          Ada tombol laporan bila menemukan postingan mencurigakan.
        </p>
      </div>

      <router-link
        to="/register"
        v-if="!auth.user"
        class="btn banner-btn"
      >
        Daftar Gratis
        <AppIcon name="arrow-right" :size="18" />
      </router-link>

      <router-link
        to="/sell"
        v-else
        class="btn banner-btn"
      >
        Mulai Jual
        <AppIcon name="arrow-right" :size="18" />
      </router-link>
    </section>
  </main>
</template>

<style scoped>
/* ==============================
   LAYOUT UTAMA
============================== */

.home-content {
  width: min(calc(100% - 112px), 1410px);
  max-width: 1410px;
  margin: 0 auto;
  padding-top: 42px;
  padding-bottom: 48px;
  box-sizing: border-box;
}

/* ==============================
   HERO
============================== */

.hero {
  width: 100%;
  background: linear-gradient(
    120deg,
    #eaf3ff 0%,
    #d6e7ff 55%,
    #c4dcff 100%
  );
  position: relative;
  overflow: hidden;
}

.hero::after {
  content: '';
  position: absolute;
  right: -120px;
  top: -140px;
  width: 420px;
  height: 420px;
  border-radius: 50%;
  background: rgba(255, 255, 255, .45);
}

.hero-grid {
  width: min(calc(100% - 112px), 1410px);
  max-width: 1410px;
  margin: 0 auto;
  box-sizing: border-box;

  display: grid;
  grid-template-columns: 1.1fr .9fr;
  align-items: center;
  gap: 40px;

  padding-top: 42px;
  padding-bottom: 42px;

  position: relative;
  z-index: 1;
}

.hero-text {
  min-width: 0;
}

.pill {
  display: inline-block;
  background: var(--blue-600);
  color: #fff;
  font-weight: 700;
  font-size: .78rem;
  letter-spacing: .06em;
  text-transform: uppercase;
  padding: 8px 16px;
  border-radius: 999px;
}

h1 {
  font-size: clamp(2.3rem, 3.5vw, 3.8rem);
  line-height: 1.12;
  font-weight: 900;
  margin: 18px 0 14px;
  color: var(--blue-900);
  letter-spacing: -.02em;
}

h1 em {
  font-style: normal;
  color: var(--blue-600);
}

.hero-text p {
  color: #2b4470;
  max-width: 580px;
  font-size: 1.02rem;
  line-height: 1.7;
}

.cta {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 24px;
}

.hero-art {
  max-width: 500px;
  justify-self: center;
  width: 100%;
}

.hero-art img {
  display: block;
  width: 100%;
  height: auto;
  object-fit: contain;
}

/* ==============================
   JUDUL SECTION
============================== */

.category-section,
.catalog-section {
  margin-bottom: 38px;
  scroll-margin-top: 90px;
}

.section-title {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  margin-bottom: 18px;
}

.section-title h2 {
  margin: 0;
  font-size: clamp(1.25rem, 2vw, 1.65rem);
  font-weight: 800;
}

/* ==============================
   KATEGORI
============================== */

.cats {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 16px;
}

.cat {
  display: grid;
  justify-items: center;
  align-content: center;
  gap: 10px;
  min-height: 130px;
  padding: 16px 10px;
  font: inherit;
  font-weight: 600;
  font-size: .9rem;
  text-align: center;
  color: var(--ink);
  cursor: pointer;
  transition: border-color .2s, box-shadow .2s, transform .2s;
}

.cat:hover {
  transform: translateY(-3px);
}

.cat:hover,
.cat.on {
  border-color: var(--blue-500);
  box-shadow: var(--shadow);
}

.cat.on {
  background: var(--blue-50);
}

.cat-ico {
  width: 58px;
  height: 58px;
  border-radius: 50%;
  background: var(--blue-50);
  color: var(--blue-600);
  display: grid;
  place-items: center;
}

.cat.on .cat-ico {
  background: #fff;
}

/* ==============================
   FILTER KATALOG
============================== */

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  padding: 18px;
  align-items: flex-end;
}

.filters .field {
  flex: 1 1 160px;
  min-width: 0;
}

.f-actions {
  display: flex;
  gap: 8px;
  flex: 0 0 auto;
}

.filters .hint {
  flex: 1 1 100%;
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0;
}

.error-message {
  margin-top: 16px;
}

/* ==============================
   PRODUK
============================== */

.grid-items {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 22px;
  margin-top: 20px;
}

.empty {
  margin-top: 18px;
  padding: 48px 20px;
  text-align: center;
}

.empty h3 {
  margin: 12px 0 6px;
}

.empty p {
  max-width: 440px;
  margin-inline: auto;
}

.pager {
  display: flex;
  justify-content: center;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  margin-top: 28px;
}

/* ==============================
   BANNER
============================== */

.banner {
  display: flex;
  align-items: center;
  gap: 22px;
  margin-top: 42px;
  padding: 26px 30px;
  border-radius: 18px;
  background: linear-gradient(
    100deg,
    var(--blue-800),
    var(--blue-600)
  );
  color: #fff;
}

.banner h3 {
  color: #fff;
  font-size: 1.25rem;
  margin-bottom: 6px;
}

.banner p {
  color: #dbe9ff;
  line-height: 1.6;
  margin: 0;
}

.banner-ico {
  width: 78px;
  height: 78px;
  flex: none;
  border-radius: 50%;
  background: rgba(255, 255, 255, .14);
  display: grid;
  place-items: center;
}

.banner-text {
  flex: 1;
  min-width: 0;
}

.banner-btn {
  background: #fff;
  color: var(--blue-700);
  flex: none;
  white-space: nowrap;
}

.banner-btn:hover {
  background: var(--blue-50);
}

/* ==============================
   LAPTOP LEBAR
============================== */

@media (min-width: 1400px) {
  .hero-grid,
  .home-content {
    width: min(calc(100% - 112px), 1410px);
  }

  .hero-grid {
    padding-top: 48px;
    padding-bottom: 48px;
  }

  .cats {
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 18px;
  }

  .grid-items {
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 24px;
  }
}

/* ==============================
   LAPTOP STANDAR
============================== */

@media (min-width: 901px) and (max-width: 1399px) {
  .hero-grid,
  .home-content {
    width: calc(100% - 80px);
  }

  .grid-items {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
  }

  .cats {
    grid-template-columns: repeat(5, minmax(0, 1fr));
  }
}

/* ==============================
   TABLET
============================== */

@media (max-width: 900px) {
  .hero-grid,
  .home-content {
    width: calc(100% - 36px);
  }

  .hero-grid {
    grid-template-columns: 1fr .8fr;
    padding-top: 32px;
    padding-bottom: 32px;
    gap: 18px;
  }

  h1 {
    font-size: clamp(2rem, 4.5vw, 2.8rem);
  }

  .hero-text p {
    font-size: .95rem;
  }

  .cats {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .grid-items {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
  }

  .banner {
    gap: 16px;
    padding: 22px;
  }
}

/* ==============================
   HP
============================== */

@media (max-width: 600px) {
  .hero-grid,
  .home-content {
    width: calc(100% - 28px);
  }

  .home-content {
    padding-top: 26px;
    padding-bottom: 32px;
  }

  .hero-grid {
    grid-template-columns: 1fr;
    padding-top: 26px;
    padding-bottom: 28px;
    gap: 14px;
    text-align: center;
  }

  .hero-art {
    max-width: 230px;
    order: -1;
  }

  .pill {
    font-size: .68rem;
    padding: 7px 12px;
  }

  h1 {
    font-size: clamp(1.9rem, 8vw, 2.5rem);
    margin: 14px 0 10px;
  }

  .hero-text p {
    font-size: .9rem;
    margin-inline: auto;
  }

  .cta {
    justify-content: center;
    margin-top: 18px;
  }

  .cta .btn {
    justify-content: center;
  }

  .category-section,
  .catalog-section {
    margin-bottom: 28px;
  }

  .section-title {
    margin-bottom: 14px;
  }

  .section-title h2 {
    font-size: 1.2rem;
  }

  .cats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .cat {
    min-height: 112px;
    padding: 12px 8px;
    font-size: .82rem;
  }

  .cat-ico {
    width: 48px;
    height: 48px;
  }

  .filters {
    padding: 14px;
    gap: 12px;
  }

  .filters .field {
    flex: 1 1 calc(50% - 12px);
  }

  .f-actions {
    width: 100%;
  }

  .f-actions .btn {
    flex: 1;
  }

  .grid-items {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-top: 14px;
  }

  .banner {
    flex-direction: column;
    text-align: center;
    padding: 22px 18px;
    margin-top: 28px;
    gap: 14px;
  }

  .banner-ico {
    width: 64px;
    height: 64px;
  }

  .banner h3 {
    font-size: 1.1rem;
  }

  .banner p {
    font-size: .88rem;
  }

  .banner-btn {
    width: 100%;
    justify-content: center;
  }

  .pager {
    gap: 8px;
  }
}

/* ==============================
   HP KECIL
============================== */

@media (max-width: 380px) {
  .hero-grid,
  .home-content {
    width: calc(100% - 22px);
  }

  .grid-items {
    grid-template-columns: 1fr;
  }

  .filters .field {
    flex: 1 1 100%;
  }

  .section-title h2 {
    font-size: 1.08rem;
  }

  .pager {
    gap: 6px;
  }

  .pager .btn {
    padding-inline: 10px;
  }
}

/* ==============================
   LAPTOP LAYAR PENDEK
============================== */

@media (min-width: 901px) and (max-height: 800px) {
  .hero-grid {
    padding-top: 28px;
    padding-bottom: 28px;
  }

  h1 {
    font-size: clamp(2rem, 3vw, 2.8rem);
    margin: 12px 0 10px;
  }

  .hero-art {
    max-width: 360px;
  }

  .home-content {
    padding-top: 28px;
  }

  .category-section,
  .catalog-section {
    margin-bottom: 26px;
  }

  .cat {
    min-height: 112px;
    padding: 12px 8px;
  }

  .cat-ico {
    width: 48px;
    height: 48px;
  }

  .banner {
    margin-top: 28px;
    padding: 18px 24px;
  }
}
</style>
