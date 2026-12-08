
<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import { api, parseError } from '../api'
import { rupiah, daysLeft } from '../format'
import { openWhatsapp } from '../whatsapp'

const rows = ref([])
const loading = ref(true)
const error = ref('')
const busyId = ref(null)

async function load() {
  loading.value = true
  try {
    rows.value = (await api.get('/wishlist')).data.data
  } catch (e) {
    error.value = parseError(e).message
  } finally {
    loading.value = false
  }
}

async function remove(row) {
  try {
    await api.delete(`/wishlist/${row.item_id}`)
    rows.value = rows.value.filter((r) => r.id !== row.id)
  } catch (e) {
    error.value = parseError(e).message
  }
}

async function contact(row) {
  busyId.value = row.item_id
  error.value = ''
  try {
    await openWhatsapp(row.item_id)
  } catch (e) {
    error.value = parseError(e).message
  } finally {
    busyId.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="container page">
    <h1 class="h">Wishlist</h1>
    <p class="muted description">
      Barang tersimpan selama masih tayang. Hubungi penjual kapan saja sebelum masa tayangnya habis.
    </p>

    <p
      v-if="error"
      class="alert alert-error"
      role="alert"
      style="margin-top: 14px"
    >
      {{ error }}
    </p>

    <div
      v-if="loading"
      class="spinner"
      role="status"
      aria-label="Memuat"
    ></div>

    <div
      v-else-if="!rows.length"
      class="empty card"
      style="margin-top: 18px"
    >
      <AppIcon name="heart" :size="36" />
      <h3>Wishlist masih kosong</h3>
      <p>Tekan ikon hati pada barang untuk menyimpannya di sini.</p>
      <router-link to="/" class="btn btn-primary" style="margin-top: 12px">
        Cari barang
      </router-link>
    </div>

    <ul v-else class="list">
      <li
        v-for="r in rows"
        :key="r.id"
        class="card row"
        :class="{ off: !r.available }"
      >
        <component
          :is="r.available ? 'router-link' : 'div'"
          :to="r.available ? `/items/${r.item_id}` : undefined"
          class="thumb"
        >
          <img
            v-if="r.item?.cover_url"
            :src="r.item.cover_url"
            :alt="r.item.title"
          />
          <AppIcon v-else name="image" :size="28" />
        </component>

        <div class="main">
          <span v-if="!r.available" class="chip chip-gray">
            Tidak tersedia
          </span>
          <span
            v-else-if="r.item?.status === 'reserved'"
            class="chip chip-warn"
          >
            Dipesan
          </span>

          <h3>
            <router-link
              v-if="r.available"
              :to="`/items/${r.item_id}`"
            >
              {{ r.item.title }}
            </router-link>
            <span v-else>
              {{ r.item?.title || 'Barang telah dihapus penjual' }}
            </span>
          </h3>

          <template v-if="r.available">
            <p class="price">{{ rupiah(r.item.price) }}</p>
            <p class="small muted item-info">
              Tayang {{ daysLeft(r.item.expires_at) }} hari lagi
              · {{ r.item.seller?.name }}
            </p>
          </template>

          <p v-else class="small muted item-info">
            Masa tayang berakhir atau barang dihapus penjual.
          </p>
        </div>

        <div class="acts">
          <button
            v-if="r.available"
            class="btn btn-wa btn-sm"
            type="button"
            :disabled="busyId === r.item_id"
            @click="contact(r)"
          >
            <AppIcon name="chat" :size="15" />
            Hubungi
          </button>

          <button
            class="btn btn-danger btn-sm"
            type="button"
            @click="remove(r)"
          >
            <AppIcon name="trash" :size="15" />
            Hapus
          </button>
        </div>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.page {
  width: 100%;
  max-width: 1410px;
  min-width: 0;
  margin-inline: auto;
  box-sizing: border-box;
}

.h {
  font-size: clamp(1.4rem, 2.5vw, 1.7rem);
  font-weight: 800;
  margin-bottom: 4px;
}

.description {
  max-width: 720px;
  line-height: 1.6;
}

.list {
  list-style: none;
  padding: 0;
  margin: 18px 0 0;
  display: grid;
  gap: 14px;
  min-width: 0;
}

.row {
  display: grid;
  grid-template-columns: 100px minmax(0, 1fr) auto;
  gap: 16px;
  padding: 14px;
  align-items: center;
  min-width: 0;
  box-sizing: border-box;
}

.row.off {
  background: #f6f8fc;
}

.row.off h3,
.row.off .thumb {
  opacity: 0.6;
}

.thumb {
  width: 100px;
  height: 80px;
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
  overflow-wrap: anywhere;
}

h3 {
  font-size: 1.02rem;
  margin: 4px 0 2px;
  line-height: 1.4;
}

h3 a {
  color: var(--ink);
  overflow-wrap: anywhere;
}

.price {
  font-weight: 800;
  color: var(--blue-600);
  margin-top: 4px;
}

.item-info {
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.acts {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  justify-content: flex-end;
  align-items: center;
}

.acts button {
  white-space: nowrap;
}

.empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 36px 20px;
  gap: 8px;
}

.empty h3 {
  margin: 4px 0 0;
}

.empty p {
  max-width: 360px;
  line-height: 1.5;
}

/* Laptop kecil dan tablet */
@media (max-width: 900px) {
  .row {
    grid-template-columns: 90px minmax(0, 1fr);
    gap: 14px;
  }

  .thumb {
    width: 90px;
    height: 76px;
  }

  .acts {
    grid-column: 2;
    justify-content: flex-start;
  }
}

/* Mobile */
@media (max-width: 600px) {
  .row {
    grid-template-columns: 76px minmax(0, 1fr);
    gap: 12px;
    padding: 12px;
  }

  .thumb {
    width: 76px;
    height: 72px;
    border-radius: 10px;
  }

  h3 {
    font-size: 0.96rem;
  }

  .price {
    font-size: 0.95rem;
  }

  .acts {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    width: 100%;
  }

  .acts button {
    width: 100%;
    justify-content: center;
    padding-inline: 8px;
  }

  .empty {
    padding: 28px 16px;
  }
}

/* HP dengan layar sangat kecil */
@media (max-width: 360px) {
  .row {
    grid-template-columns: 64px minmax(0, 1fr);
    gap: 10px;
    padding: 10px;
  }

  .thumb {
    width: 64px;
    height: 64px;
  }

  .acts {
    grid-template-columns: 1fr;
  }
}
</style>
