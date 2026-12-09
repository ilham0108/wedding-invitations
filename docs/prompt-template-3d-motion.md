# Prompt pembuatan template 3D Motion

Salin seluruh blok di bawah ke alat AI pembuat desain (misalnya Antigravity). Isi dulu bagian **BRIEF** di paling atas. Bagian lain tidak perlu diubah.

Prompt ini merujuk ke [`template-3d-motion.md`](template-3d-motion.md) dan contoh paket [`contoh-template-3d/`](contoh-template-3d/). Kalau alat AI-nya tidak bisa membuka file di komputer ini, lampirkan kedua file itu bersama prompt.

---

```text
# BRIEF (isi bagian ini)
Nama template      : [contoh: Emerald Garden]
Slug               : [contoh: emerald-garden]
Jenis acara        : [wedding / engagement / birthday / anniversary / graduation / baby-shower / corporate / event / other]
Kategori           : [slug dan nama kategori, contoh: wedding / Wedding]
Tema visual        : [contoh: taman hijau zamrud, bunga putih, emas pucat, render 3D lembut]
Warna              : [utama #......, kedua #......, latar #......, teks #......]  (boleh dikosongkan, pilihkan yang cocok)
Font               : [judul dan isi, contoh: Cormorant Garamond / DM Sans]
Ornamen bergerak   : [contoh: bunga sudut bergoyang, dua lentera berayun, kupu-kupu melayang, kilau menyapu]
Pembuka sampul     : [doors / flip / envelope / none]
Bagian (urut)      : [contoh: cover, greeting, couple, quote, event, countdown, maps, gallery, story, wishes, gift, rsvp, closing]
Bahasa teks        : Indonesia
Contoh isi         : [nama mempelai, orang tua, tanggal, tempat, atau "buatkan contoh fiktif"]

# TUGAS
Buat satu template undangan digital bergerak (3D Motion) untuk aplikasi Invitefully, dalam bentuk paket
siap impor. Ikuti semua aturan di file berikut, dan jadikan contoh paketnya acuan struktur:
- C:\laragon\www\wedding-invitations\docs\template-3d-motion.md
- C:\laragon\www\wedding-invitations\docs\contoh-template-3d\  (template.json, assets/, library/)

Baca keduanya sampai habis sebelum mulai. Kalau ada yang bertentangan antara brief dan aturan, ikuti aturan
dan catat perbedaannya di laporan akhir.

# HASIL YANG DIMINTA
Satu folder bernama sesuai slug, berisi:
1. template.json   format "invitefully-template", version 1, struktur persis seperti contoh paket.
2. assets/         semua ornamen, foto contoh, dan gambar latar (WebP, tanpa subfolder).
3. library/        bingkai kartu (card_frame), gambar pembatas (divider), dan bila ada musik.
4. PREVIEW.md      daftar setiap file gambar: isi, ukuran piksel, anchor, gerak, dan bagian yang memakainya.
5. <slug>.zip      isi folder di-zip sehingga template.json ada di tingkat teratas zip.

Jangan membuat HTML, CSS, JavaScript, Three.js, canvas, atau video. Aplikasi tidak menjalankan kode
template. Semua gerak harus memakai pengaturan builder yang tercantum di template-3d-motion.md.

# ATURAN ASET (WAJIB, ini yang paling sering salah)
1. Setiap benda yang bergerak adalah file PNG/WebP transparan tersendiri: tiap bunga sudut, tiap lentera,
   tiap sulur, kupu-kupu, cahaya, pita kilau.
2. Benda yang bergerak TIDAK BOLEH ikut dilukis di gambar latar atau bingkai. Latar dan bingkai hanya berisi
   bagian yang diam. Kalau dilukis di keduanya, benda itu tampil dobel.
3. Kalau membuat render 3D, render per lapisan: bingkai tanpa bunga, bunga tanpa bingkai, lentera sendiri,
   dengan arah cahaya dan sudut kamera yang sama supaya tetap menyatu.
4. Potong tepi transparan yang kosong. Titik gantung harus menyentuh tepi gambar yang menjadi anchor:
   rantai lentera menyentuh tepi atas (anchor "top"), bunga pojok kiri atas menempel di pojok kiri atas
   gambarnya (anchor "top-left"). Gerak "sway" berputar di titik itu.
5. Bingkai kartu berbentuk potret (contoh 900 x 1488). Di ketinggian card_frame_band, sisi bingkai harus
   lurus dan polos, tanpa bunga, ukiran yang berubah, atau lentera, karena hanya baris itu yang dipanjangkan.
   Bagian tengah bingkai transparan atau berwarna rata.
6. Format WebP. Lebar ornamen 600 sampai 1200 px, pola halus 600 px. Satu file di bawah 10 MB, seluruh
   template sebaiknya di bawah 3 MB. Tanpa SVG, GIF, atau video.
7. Nama file hanya huruf kecil, angka, strip, dan titik. Contoh: bunga-kiri-atas.webp.

# ATURAN template.json
- Setiap gambar ornamen dan foto ditulis sebagai "/storage/<slug>/<nama>.webp", dan alamat yang sama
  dipetakan di "assets" ke "assets/<nama>.webp". Jangan pakai alamat relatif seperti "assets/x.webp" di
  dalam definition.
- Bingkai kartu dan pembatas lewat "library" (card_frame, divider). Di "decoration" cukup
  "card_frame": "image" dan "divider": "image".
- "design": "classic". Untuk kartu: "section_layout": "cards".
- Semua nilai di "decoration" ditulis sebagai teks, misalnya "card_safe_top": "24".
- Hanya pakai key dan nilai yang tercantum di template-3d-motion.md. Nilai lain ditolak saat impor.
- Ornamen diam wajib ditulis "motion": "none", karena bawaannya "sway".
- Ukur card_safe_top, card_safe_bottom (persen tinggi bingkai) dan card_safe_side (persen lebar kartu) dari
  gambar bingkai dan ornamen sudutnya, supaya teks tidak pernah tertutup.
- Bagian berlatar gelap memakai "background": "primary". Kalau bingkainya berbeda, isi di
  default_configuration bagian itu: "card_frame_style": "image", "card_frame": "/storage/...".
- Teks bawaan (judul bagian, salam, label tombol) di default_configuration. Nama, tanggal, tempat, dan foto
  contoh di sample_content.

# ATURAN TATA LETAK DAN KETERBACAAN
- Ornamen layer "front" hanya di sudut dan tepi. Tidak boleh menutupi teks, tombol, atau formulir, termasuk
  di layar 360 x 640.
- Ornamen yang harus menempel ke tepi diletakkan di y 0 atau 100, karena tinggi bagian berubah mengikuti isi.
- Kontras teks terhadap latar di belakangnya minimal 4,5:1, termasuk saat cahaya glow atau shimmer paling
  terang. Teks terang di atas latar gelap, teks gelap di atas latar terang.
- Secukupnya: sekitar 4 bunga sudut dan 2 benda tambahan per kartu. Jangan puluhan ornamen bergerak.
- Efek masuk dibuat bergiliran (delay 0; 0,15; 0,3; 0,45 detik) supaya tidak muncul serentak.

# PEMERIKSAAN SEBELUM SELESAI
Periksa sendiri dan tulis hasilnya di laporan akhir:
[ ] template.json valid JSON dan "format" = "invitefully-template".
[ ] Setiap alamat "/storage/..." di definition ada di "assets", dan setiap file yang dirujuk ada di folder.
[ ] Tidak ada benda bergerak yang juga terlukis di latar atau bingkai.
[ ] Semua ornamen sudah dipotong tepinya, dan titik gantungnya di tepi anchor.
[ ] Bingkai polos dan lurus di ketinggian card_frame_band.
[ ] Semua file WebP/PNG/JPG, tiap file di bawah 10 MB, total sebaiknya di bawah 3 MB.
[ ] Zip berisi template.json di tingkat teratas, bukan di dalam folder.

# LAPORAN AKHIR
Tulis singkat dalam bahasa Indonesia:
- lokasi folder dan zip;
- daftar bagian beserta ornamen dan geraknya;
- nilai card_safe_* dan card_frame_band yang dipilih, dan dari mana diukur;
- perbedaan dari brief, kalau ada, dan alasannya;
- hasil daftar pemeriksaan di atas.
```

---

## Setelah AI selesai

1. Buka **Admin → Template → Impor**, lalu unggah `<slug>.zip`.
2. Kalau ditolak, salin pesan kesalahannya ke AI dan minta perbaikan paket.
3. Buka template di builder. Periksa di 360 × 640 dan 390 × 844, terutama ornamen yang menutupi teks dan posisi bingkai.
4. Publikasikan dari builder.
