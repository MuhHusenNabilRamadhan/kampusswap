FOLDER GAMBAR STATIS KAMPUSSWAP
===============================
Isi folder public/images/ dilayani apa adanya oleh Vite pada alamat /images/<nama-file>.
Cara memakai di komponen Vue:   <img src="/images/logo.svg" alt="...">
Daftar nama file yang dipakai aplikasi ada di src/config.js (satu tempat saja).

File bawaan:
  logo.svg         Logo horizontal (ikon + tulisan) untuk header dan footer. Tinggi tampil +-44px.
  logo-mark.svg    Ikon logo saja (layar kecil). Disarankan persegi / bulat.
  favicon.svg      Ikon tab browser.
  hero.svg         Ilustrasi besar di beranda (rasio +-4:3).
  placeholder.svg  Gambar pengganti jika sebuah barang belum punya foto.

Mengganti dengan logo sendiri:
  1. Timpa file di atas dengan file milikmu (nama sama), ATAU
  2. Taruh file baru (mis. logo.png) lalu ubah nama file di src/config.js.
Saran: SVG atau PNG transparan. Logo horizontal lebar 250-400px, ikon 128x128px.

Foto barang yang diunggah penjual TIDAK disimpan di sini; itu disimpan backend di storage/app/public.
