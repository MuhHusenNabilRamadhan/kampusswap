
<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'
import { rupiah } from '../format'
import { auth } from '../auth'
import { IMAGES } from '../config'

const props = defineProps({
  item: { type: Object, required: true },
  categorySlug: { type: String, default: '' },
  showHeart: { type: Boolean, default: true },
})

const emit = defineEmits(['toggle-wishlist'])

const loggedIn = computed(() => !!auth.user)
</script>

<template>
  <article class="card item">
    <router-link
      :to="`/items/${item.id}`"
      class="media"
      :aria-label="`Lihat ${item.title}`"
    >
      <img
        v-if="item.cover_url"
        :src="item.cover_url"
        :alt="item.title"
        loading="lazy"
      />
      <img
        v-else
        :src="IMAGES.placeholder"
        alt="Belum ada foto"
        class="ph-img"
        loading="lazy"
      />

      <span v-if="item.warning" class="warn-flag">
        <AppIcon name="alert" :size="14" />
        Tanda bahaya
      </span>
    </router-link>

    <button
      v-if="showHeart"
      type="button"
      class="heart"
      :class="{ on: item.wishlisted }"
      :aria-label="item.wishlisted ? 'Hapus dari wishlist' : 'Simpan ke wishlist'"
      :aria-pressed="!!item.wishlisted"
      @click="emit('toggle-wishlist', item)"
    >
      <AppIcon name="heart" :size="18" />
    </button>

    <div class="body">
      <span v-if="item.category" class="cat">{{ item.category }}</span>

      <h3 class="title">
        <router-link :to="`/items/${item.id}`">
          {{ item.title }}
        </router-link>
      </h3>

      <template v-if="loggedIn && item.price !== undefined">
        <p class="price">
          {{ rupiah(item.price) }}
          <small v-if="item.negotiable">bisa nego</small>
        </p>

        <div class="row">
          <span
            class="chip"
            :class="item.status === 'reserved' ? 'chip-warn' : 'chip-ok'"
          >
            {{ item.status_label }}
          </span>

          <span v-if="item.condition_label" class="chip chip-gray">
            {{ item.condition_label }}
          </span>
        </div>

        <p v-if="item.seller" class="seller small muted">
          {{ item.seller.name }}
          <span v-if="item.prodi || item.seller.prodi">
            · {{ item.prodi || item.seller.prodi }}
          </span>
        </p>
      </template>

      <template v-else>
        <p class="desc small muted">{{ item.short_description }}</p>

        <router-link
          :to="{ path: '/login', query: { redirect: `/items/${item.id}`, need: '1' } }"
          class="lock small"
        >
          <AppIcon name="lock" :size="14" />
          Masuk untuk lihat harga
        </router-link>
      </template>
    </div>
  </article>
</template>

<style scoped>
.item {
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  overflow: hidden;
  transition: box-shadow 0.18s, transform 0.18s;
}

.item:hover {
  box-shadow: var(--shadow);
  transform: translateY(-2px);
}

/* Gambar barang */
.media {
  position: relative;
  display: block;
  width: 100%;
  aspect-ratio: 4 / 3;
  background: var(--blue-50);
  overflow: hidden;
}

.media img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* Tanda bahaya */
.warn-flag {
  position: absolute;
  left: 10px;
  top: 10px;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  max-width: calc(100% - 20px);
  background: #c2410c;
  color: #fff;
  font-size: 0.74rem;
  font-weight: 800;
  padding: 4px 9px;
  border-radius: 999px;
}

/* Wishlist */
.heart {
  position: absolute;
  right: 10px;
  top: 10px;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 0;
  background: rgba(255, 255, 255, 0.95);
  color: var(--muted);
  display: grid;
  place-items: center;
  cursor: pointer;
  box-shadow: var(--shadow-sm);
  transition: color 0.18s, transform 0.18s;
}

.heart:hover {
  color: var(--blue-600);
  transform: scale(1.05);
}

.heart.on {
  color: #e11d48;
}

.heart.on :deep(svg) {
  fill: currentColor;
}

/* Konten kartu */
.body {
  padding: 12px 14px 15px;
  display: grid;
  gap: 6px;
  align-content: start;
  flex: 1;
  min-width: 0;
}

.cat {
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--blue-600);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.title {
  min-width: 0;
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.4;
}

.title a {
  color: var(--ink);
  text-decoration: none;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  overflow-wrap: anywhere;
}

.title a:hover {
  color: var(--blue-600);
}

/* Harga */
.price {
  font-size: 1.12rem;
  font-weight: 800;
  color: var(--blue-600);
  overflow-wrap: anywhere;
}

.price small {
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--muted);
  margin-left: 4px;
}

/* Status dan kondisi */
.row {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  align-items: center;
}

/* Deskripsi */
.desc {
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
  overflow-wrap: anywhere;
  line-height: 1.5;
}

/* Login */
.lock {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
  margin-top: 2px;
  width: fit-content;
}

/* Penjual */
.seller {
  margin-top: 2px;
  overflow-wrap: anywhere;
  line-height: 1.5;
}

/* Laptop */
@media (max-width: 1200px) {
  .body {
    padding: 11px 12px 13px;
    gap: 6px;
  }

  .title {
    font-size: 0.95rem;
  }

  .price {
    font-size: 1.05rem;
  }
}

/* Tablet */
@media (max-width: 760px) {
  .media {
    aspect-ratio: 4 / 3;
  }

  .body {
    padding: 10px 11px 12px;
  }

  .cat {
    font-size: 0.68rem;
  }

  .title {
    font-size: 0.92rem;
  }

  .price {
    font-size: 1rem;
  }

  .msg {
    max-width: 100%;
  }
}

/* Mobile */
@media (max-width: 520px) {
  .item:hover {
    transform: none;
  }

  .media {
    aspect-ratio: 4 / 3;
  }

  .heart {
    width: 32px;
    height: 32px;
    right: 8px;
    top: 8px;
  }

  .warn-flag {
    left: 8px;
    top: 8px;
    font-size: 0.68rem;
    padding: 4px 7px;
  }

  .body {
    padding: 9px 10px 11px;
    gap: 5px;
  }

  .cat {
    font-size: 0.65rem;
  }

  .title {
    font-size: 0.88rem;
    line-height: 1.35;
  }

  .price {
    font-size: 0.95rem;
  }

  .price small {
    font-size: 0.68rem;
  }

  .desc {
    font-size: 0.78rem;
  }

  .lock {
    font-size: 0.75rem;
    gap: 4px;
  }

  .seller {
    font-size: 0.75rem;
  }
}

/* Mobile kecil */
@media (max-width: 380px) {
  .body {
    padding: 8px 9px 10px;
  }

  .title {
    font-size: 0.82rem;
  }

  .price {
    font-size: 0.88rem;
  }

  .row {
    gap: 4px;
  }
}
</style>
