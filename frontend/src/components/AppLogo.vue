
<script setup>
import { IMAGES } from '../config'
</script>

<template>
  <router-link
    to="/"
    class="logo"
    aria-label="KampusSwap, ke beranda"
  >
    <!-- Logo lengkap untuk laptop dan tablet -->
    <img
      :src="IMAGES.logo"
      alt="KampusSwap"
      class="full"
      width="180"
      height="44"
    />

    <!-- Logo simbol untuk perangkat mobile -->
    <img
      :src="IMAGES.logoMark"
      alt=""
      class="mark"
      width="40"
      height="40"
    />
  </router-link>
</template>

<style scoped>
/* ==============================
   LOGO UTAMA
============================== */

.logo {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  text-decoration: none !important;
  line-height: 1;
  min-width: 0;
}

.full {
  display: block;
  width: auto;
  height: 44px;
  max-width: 190px;
  object-fit: contain;
}

.mark {
  display: none;
  width: 40px;
  height: 40px;
  object-fit: contain;
}

/* ==============================
   LAPTOP STANDAR
============================== */

@media (min-width: 901px) and (max-width: 1399px) {
  .full {
    height: 40px;
    max-width: 165px;
  }
}

/* ==============================
   TABLET
============================== */

@media (max-width: 900px) {
  .full {
    height: 40px;
    max-width: 170px;
  }
}

/* ==============================
   MOBILE
============================== */

@media (max-width: 600px) {
  .full {
    display: none;
  }

  .mark {
    display: block;
    width: 38px;
    height: 38px;
  }
}

/* ==============================
   HP KECIL
============================== */

@media (max-width: 380px) {
  .mark {
    width: 35px;
    height: 35px;
  }
}
</style>
