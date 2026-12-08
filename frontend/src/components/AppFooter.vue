
<script setup>
import AppLogo from './AppLogo.vue'
</script>

<template>
  <footer class="footer">
    <div class="container footer-content">
      <div class="footer-grid">

        <!-- BRAND -->
        <div class="brand">
          <AppLogo />

          <p class="small muted">
            Etalase dan penghubung jual-beli barang bekas antar-mahasiswa.
            Transaksi dilakukan langsung di luar platform.
          </p>
        </div>

        <!-- TAUTAN -->
        <div class="footer-links">
          <h4>Tautan</h4>

          <router-link to="/">Beranda</router-link>
          <router-link :to="{ path: '/', hash: '#kategori' }">
            Kategori
          </router-link>
          <router-link to="/sell">Jual Barang</router-link>
          <router-link to="/wishlist">Wishlist</router-link>
        </div>

        <!-- TIPS -->
        <div class="footer-tips">
          <h4>Tips Aman COD</h4>

          <p class="small">
            Bertemu di titik temu resmi kampus pada jam ramai,
            cek barang sebelum membayar, dan laporkan postingan
            yang mencurigakan.
          </p>
        </div>

      </div>
    </div>

    <!-- COPYRIGHT -->
    <div class="copy">
      © {{ new Date().getFullYear() }} KampusSwap. All rights reserved.
    </div>
  </footer>
</template>

<style scoped>
/* ==============================
   FOOTER UTAMA
============================== */

.footer {
  width: 100%;
  background: #f4f8ff;
  border-top: 1px solid var(--line);
  margin-top: 40px;
}

/* Samakan lebar dengan konten halaman utama */
.footer-content {
  width: min(calc(100% - 112px), 1410px);
  max-width: 1410px;
  margin: 0 auto;
  box-sizing: border-box;
}

/* ==============================
   GRID FOOTER
============================== */

.footer-grid {
  display: grid;
  grid-template-columns: 1.3fr .7fr 1.2fr;
  gap: 70px;
  padding-top: 38px;
  padding-bottom: 36px;
  align-items: start;
}

/* ==============================
   BRAND
============================== */

.brand {
  display: grid;
  gap: 14px;
  align-content: start;
  max-width: 400px;
}

.brand p {
  max-width: 380px;
  line-height: 1.7;
  margin: 0;
}

/* ==============================
   TAUTAN
============================== */

.footer-links {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.footer h4 {
  font-size: 1rem;
  font-weight: 800;
  color: var(--ink);
  margin: 0 0 14px;
}

.footer-links a {
  display: inline-block;
  color: var(--muted);
  font-size: .9rem;
  padding: 5px 0;
  text-decoration: none;
  transition: color .2s, transform .2s;
}

.footer-links a:hover {
  color: var(--blue-600);
  transform: translateX(3px);
}

/* ==============================
   TIPS COD
============================== */

.footer-tips {
  max-width: 420px;
}

.footer-tips p {
  color: var(--muted);
  font-size: .9rem;
  line-height: 1.8;
  margin: 0;
}

/* ==============================
   COPYRIGHT
============================== */

.copy {
  width: 100%;
  box-sizing: border-box;
  background: var(--blue-800);
  color: #dbe9ff;
  text-align: center;
  padding: 16px 20px;
  font-size: .84rem;
}

/* ==============================
   LAPTOP STANDAR
============================== */

@media (min-width: 901px) and (max-width: 1399px) {
  .footer-content {
    width: calc(100% - 80px);
  }

  .footer-grid {
    gap: 40px;
  }
}

/* ==============================
   TABLET
============================== */

@media (max-width: 900px) {
  .footer-content {
    width: calc(100% - 36px);
  }

  .footer-grid {
    grid-template-columns: 1.2fr .8fr;
    gap: 30px;
    padding-top: 30px;
    padding-bottom: 28px;
  }

  .brand {
    grid-column: 1 / -1;
    max-width: 500px;
  }

  .footer-tips {
    max-width: 100%;
  }
}

/* ==============================
   HP
============================== */

@media (max-width: 600px) {
  .footer {
    margin-top: 28px;
  }

  .footer-content {
    width: calc(100% - 28px);
  }

  .footer-grid {
    grid-template-columns: 1fr;
    gap: 24px;
    padding-top: 28px;
    padding-bottom: 26px;
  }

  .brand {
    grid-column: auto;
    max-width: 100%;
  }

  .brand p,
  .footer-tips p {
    font-size: .86rem;
  }

  .footer h4 {
    margin-bottom: 10px;
  }

  .footer-links a {
    font-size: .88rem;
    padding: 4px 0;
  }

  .copy {
    padding: 14px 12px;
    font-size: .78rem;
  }
}

/* ==============================
   HP KECIL
============================== */

@media (max-width: 380px) {
  .footer-content {
    width: calc(100% - 22px);
  }

  .footer-grid {
    gap: 20px;
  }
}
</style>
