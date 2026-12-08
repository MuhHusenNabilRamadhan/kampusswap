
<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import { api, parseError } from '../api'

const props = defineProps({ id: { type: String, default: '' } })
const router = useRouter()
const editing = computed(() => !!props.id)

const meta = ref(null)
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const errors = ref({})

const form = reactive({
  title: '',
  category_id: '',
  description: '',
  price: '',
  negotiable: true,
  condition: 'bekas_layak',
  completeness: '',
  prodi: '',
  cod_point_id: ''
})

const existing = ref([])
const removeIds = ref([])
const newFiles = ref([])

const maxImages = computed(() => meta.value?.max_images || 5)
const keptCount = computed(() => existing.value.filter((i) => !removeIds.value.includes(i.id)).length)
const totalImages = computed(() => keptCount.value + newFiles.value.length)

onMounted(async () => {
  try {
    meta.value = (await api.get('/meta')).data

    if (editing.value) {
      const { data } = await api.get(`/items/${props.id}`)
      const it = data.data

      if (!it.is_owner) {
        router.replace(`/items/${props.id}`)
        return
      }

      Object.assign(form, {
        title: it.title,
        category_id: it.category_id,
        description: it.description,
        price: it.price,
        negotiable: it.negotiable,
        condition: it.condition,
        completeness: it.completeness,
        prodi: it.prodi || '',
        cod_point_id: it.cod_point_id
      })

      existing.value = it.images
    }
  } catch (e) {
    error.value = parseError(e).message
  } finally {
    loading.value = false
  }
})

function pickFiles(ev) {
  const list = Array.from(ev.target.files || [])

  for (const file of list) {
    if (totalImages.value >= maxImages.value) {
      error.value = `Maksimal ${maxImages.value} foto.`
      break
    }

    if (!file.type.startsWith('image/')) {
      error.value = 'Hanya file gambar yang diterima.'
      continue
    }

    if (file.size > 2 * 1024 * 1024) {
      error.value = `${file.name} lebih dari 2 MB.`
      continue
    }

    newFiles.value.push({
      file,
      url: URL.createObjectURL(file)
    })
  }

  ev.target.value = ''
}

function dropNew(i) {
  URL.revokeObjectURL(newFiles.value[i].url)
  newFiles.value.splice(i, 1)
}

function toggleRemove(id) {
  removeIds.value = removeIds.value.includes(id)
    ? removeIds.value.filter((x) => x !== id)
    : [...removeIds.value, id]
}

onBeforeUnmount(() => {
  newFiles.value.forEach((f) => URL.revokeObjectURL(f.url))
})

async function submit() {
  error.value = ''
  errors.value = {}

  if (totalImages.value < 1) {
    error.value = 'Tambahkan minimal 1 foto.'
    return
  }

  saving.value = true

  try {
    const fd = new FormData()

    fd.append('title', form.title)
    fd.append('category_id', form.category_id)
    fd.append('description', form.description)
    fd.append('price', form.price)
    fd.append('negotiable', form.negotiable ? '1' : '0')
    fd.append('condition', form.condition)
    fd.append('completeness', form.completeness)

    if (form.prodi) fd.append('prodi', form.prodi)

    fd.append('cod_point_id', form.cod_point_id)

    newFiles.value.forEach((f) => fd.append('images[]', f.file))

    if (editing.value) {
      fd.append('_method', 'PUT')
      removeIds.value.forEach((id) => fd.append('remove_image_ids[]', id))
    }

    const { data } = await api.post(
      editing.value ? `/items/${props.id}` : '/items',
      fd
    )

    router.push(`/items/${data.data.id}`)
  } catch (e) {
    const p = parseError(e)
    errors.value = p.fields
    error.value = Object.keys(p.fields).length
      ? 'Periksa kembali isian yang ditandai.'
      : p.message
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="container page">
    <div class="wrap">
      <h1 class="h">{{ editing ? 'Ubah Postingan' : 'Jual Barang' }}</h1>
      <p class="muted intro">
        Isi data selengkap mungkin. Chatbot menjawab pertanyaan pembeli langsung dari data ini.
      </p>

      <div v-if="loading" class="spinner" role="status" aria-label="Memuat"></div>

      <form
        v-else
        class="card card-pad stack form-card"
        @submit.prevent="submit"
        novalidate
      >
        <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>

        <div class="field">
          <label for="title">Judul barang</label>
          <input
            id="title"
            v-model="form.title"
            class="input"
            maxlength="100"
            placeholder="mis. Buku Kalkulus Edisi 9"
            required
          />
          <span v-if="errors.title" class="field-error">{{ errors.title }}</span>
        </div>

        <div class="form-grid">
          <div class="field">
            <label for="cat">Kategori</label>
            <select id="cat" v-model="form.category_id" class="input" required>
              <option value="" disabled>Pilih kategori</option>
              <option
                v-for="c in meta?.categories || []"
                :key="c.id"
                :value="c.id"
              >
                {{ c.name }}
              </option>
            </select>
            <span v-if="errors.category_id" class="field-error">{{ errors.category_id }}</span>
          </div>

          <div class="field">
            <label for="price">Harga kasar (Rp)</label>
            <input
              id="price"
              v-model="form.price"
              class="input"
              type="number"
              min="0"
              inputmode="numeric"
              placeholder="150000"
              required
            />
            <span v-if="errors.price" class="field-error">{{ errors.price }}</span>
          </div>
        </div>

        <label class="checkbox">
          <input v-model="form.negotiable" type="checkbox" />
          Harga bisa nego
        </label>

        <div class="form-grid">
          <div class="field">
            <label for="cond">Kondisi</label>
            <select id="cond" v-model="form.condition" class="input">
              <option
                v-for="c in meta?.conditions || []"
                :key="c.value"
                :value="c.value"
              >
                {{ c.label }}
              </option>
            </select>
            <span v-if="errors.condition" class="field-error">{{ errors.condition }}</span>
          </div>

          <div class="field">
            <label for="cod">Titik COD (daftar resmi)</label>
            <select id="cod" v-model="form.cod_point_id" class="input" required>
              <option value="" disabled>Pilih titik temu</option>
              <option
                v-for="p in meta?.cod_points || []"
                :key="p.id"
                :value="p.id"
              >
                {{ p.name }}
              </option>
            </select>
            <span v-if="errors.cod_point_id" class="field-error">{{ errors.cod_point_id }}</span>
          </div>
        </div>

        <div class="field">
          <label for="comp">Kelengkapan</label>
          <input
            id="comp"
            v-model="form.completeness"
            class="input"
            maxlength="255"
            placeholder="mis. Unit + charger + dus"
            required
          />
          <span v-if="errors.completeness" class="field-error">{{ errors.completeness }}</span>
        </div>

        <div class="field">
          <label for="prodi">
            Prodi / mata kuliah terkait <span class="muted">(opsional)</span>
          </label>
          <input
            id="prodi"
            v-model="form.prodi"
            class="input"
            maxlength="100"
            placeholder="mis. Teknik Informatika"
          />
        </div>

        <div class="field">
          <label for="desc">Deskripsi</label>
          <textarea
            id="desc"
            v-model="form.description"
            class="input description"
            maxlength="1000"
            placeholder="Ceritakan kondisi, minus, dan hal penting lainnya."
            required
          ></textarea>
          <span v-if="errors.description" class="field-error">{{ errors.description }}</span>
        </div>

        <div class="field">
          <span class="label">Foto ({{ totalImages }}/{{ maxImages }})</span>

          <div class="photos">
            <div
              v-for="im in existing"
              :key="im.id"
              class="ph"
              :class="{ gone: removeIds.includes(im.id) }"
            >
              <img :src="im.url" alt="Foto tersimpan" />
              <button
                type="button"
                class="x"
                :aria-label="removeIds.includes(im.id) ? 'Batalkan hapus' : 'Hapus foto'"
                @click="toggleRemove(im.id)"
              >
                <AppIcon :name="removeIds.includes(im.id) ? 'refresh' : 'x'" :size="14" />
              </button>
            </div>

            <div v-for="(f, i) in newFiles" :key="f.url" class="ph">
              <img :src="f.url" alt="Foto baru" />
              <button
                type="button"
                class="x"
                aria-label="Hapus foto"
                @click="dropNew(i)"
              >
                <AppIcon name="x" :size="14" />
              </button>
            </div>

            <label v-if="totalImages < maxImages" class="ph add">
              <AppIcon name="image" :size="26" />
              <span class="small">Tambah foto</span>
              <input
                type="file"
                accept="image/*"
                multiple
                hidden
                @change="pickFiles"
              />
            </label>
          </div>

          <span class="hint">Maksimal {{ maxImages }} foto, masing-masing 2 MB.</span>
          <span v-if="errors.images" class="field-error">{{ errors.images }}</span>
        </div>

        <p class="alert alert-info small info-text">
          Postingan tayang {{ meta?.listing_days || 30 }} hari dan bisa diperpanjang.
          Barang/jasa terlarang (mis. joki tugas, obat-obatan) otomatis ditolak.
        </p>

        <div class="end">
          <router-link
            :to="editing ? `/items/${id}` : '/'"
            class="btn btn-ghost"
          >
            Batal
          </router-link>

          <button class="btn btn-primary" type="submit" :disabled="saving">
            {{ saving ? 'Menyimpan...' : editing ? 'Simpan perubahan' : 'Terbitkan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<style scoped>
.wrap {
  max-width: 720px;
  width: 100%;
  margin: 0 auto;
  min-width: 0;
}

.h {
  font-size: 1.7rem;
  font-weight: 800;
  margin-bottom: 4px;
}

.intro {
  line-height: 1.6;
  overflow-wrap: anywhere;
}

.form-card {
  margin-top: 18px;
  min-width: 0;
}

.form-card .field {
  min-width: 0;
}

.form-card .input {
  width: 100%;
  min-width: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  min-width: 0;
}

.description {
  min-height: 120px;
  resize: vertical;
}

.photos {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  min-width: 0;
}

.ph {
  position: relative;
  width: 104px;
  height: 104px;
  flex: 0 0 auto;
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid var(--line);
  background: var(--blue-50);
}

.ph img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.ph.gone img {
  opacity: 0.3;
  filter: grayscale(1);
}

.ph .x {
  position: absolute;
  right: 5px;
  top: 5px;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  border: 0;
  background: rgba(15, 36, 71, 0.75);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
}

.ph.add {
  display: grid;
  place-items: center;
  align-content: center;
  gap: 4px;
  color: var(--blue-600);
  border: 2px dashed var(--blue-200);
  cursor: pointer;
  text-align: center;
}

.ph.add:hover {
  background: var(--blue-100);
}

.info-text {
  line-height: 1.6;
  overflow-wrap: anywhere;
}

.end {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

@media (max-width: 760px) {
  .wrap {
    max-width: 620px;
  }

  .h {
    font-size: 1.55rem;
  }

  .form-grid {
    gap: 12px;
  }

  .ph {
    width: 92px;
    height: 92px;
  }
}

@media (max-width: 520px) {
  .wrap {
    max-width: 100%;
  }

  .h {
    font-size: 1.45rem;
  }

  .form-card {
    padding: 18px 15px;
  }

  .form-grid {
    grid-template-columns: 1fr;
    gap: 14px;
  }

  .photos {
    gap: 9px;
  }

  .ph {
    width: calc((100% - 18px) / 3);
    height: auto;
    aspect-ratio: 1;
    border-radius: 10px;
  }

  .end {
    display: grid;
    grid-template-columns: 1fr 1.5fr;
    gap: 8px;
  }

  .end .btn {
    justify-content: center;
    padding-left: 8px;
    padding-right: 8px;
    white-space: normal;
    text-align: center;
  }
}

@media (max-width: 360px) {
  .form-card {
    padding: 16px 12px;
  }

  .h {
    font-size: 1.35rem;
  }

  .photos {
    gap: 8px;
  }

  .ph {
    width: calc((100% - 16px) / 3);
  }

  .end {
    grid-template-columns: 1fr;
  }
}
</style>
