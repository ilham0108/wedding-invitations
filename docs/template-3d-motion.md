# Aturan membuat template 3D Motion siap impor (.zip)

Dokumen ini untuk siapa pun yang membuat template undangan bergerak untuk Invitefully, termasuk alat AI pembuat desain. Ikuti aturannya, zip hasilnya, lalu impor di **Admin → Template → Impor**. Template masuk sebagai draf, diperiksa di builder, lalu dipublikasikan.

Contoh paket yang lolos impor ada di [`docs/contoh-template-3d/`](contoh-template-3d/). `MotionTemplateExampleTest` mengimpornya setiap kali tes dijalankan, jadi contoh itu selalu sesuai dengan aplikasi.

## 1. Prinsip: gerak dibuat oleh builder, bukan oleh kode template

Paket tidak boleh berisi JavaScript, CSS, Three.js, WebGL, atau video. Semua gerak berasal dari fitur builder yang dinyalakan lewat `template.json`:

| Gerak | Pengaturan |
|---|---|
| Ornamen masuk saat bagian tampil (memudar, dari atas, membesar, dll.) | `enter`, `duration`, `delay` per ornamen |
| Ornamen bergerak terus (bergoyang, melayang, berdenyut, kilau menyapu) | `motion` per ornamen |
| Lapisan bergeser saat digulir atau ponsel dimiringkan (parallax) | `depth` per ornamen + `decoration.depth_motion` |
| Sampul terbuka seperti pintu, kartu dibalik, atau amplop | `decoration.opening` |
| Setiap bagian menjadi kartu berbingkai | `decoration.section_layout = cards` + bingkai |
| Kartu ikut miring mengikuti ponsel atau kursor | `decoration.card_tilt = on` |
| Kartu masuk dengan putaran 3D | `decoration.animation = card3d` |
| Kelopak atau kilau berjatuhan saat undangan dibuka | `decoration.particles` |

Kalau sebuah efek tidak ada di tabel ini, efek itu tidak bisa dibawa. Ganti dengan efek terdekat, atau minta fitur baru ke developer.

## 2. Aturan aset: yang bergerak harus jadi file sendiri

Ini aturan terpenting. Builder hanya bisa menggerakkan gambar utuh. Bunga yang dilukis menyatu di dalam bingkai tidak bisa bergoyang sendiri.

1. **Satu bagian yang bergerak = satu file transparan.** Bunga sudut, lentera, sulur, daun, burung, dan tirai masing-masing jadi PNG atau WebP dengan latar transparan.
2. **Jangan lukis ornamen yang bergerak ke dalam latar atau bingkai.** Gambar latar dan bingkai hanya berisi bagian yang diam. Kalau bunga ada di bingkai *dan* ada file bunga terpisah, bunganya tampil dobel.
3. **Buat render 3D per lapisan, bukan satu render utuh.** Render bingkai tanpa bunga, lalu render bunga tanpa bingkai, dengan cahaya dan sudut kamera yang sama.
4. **Potong tepi transparan yang kosong.** Posisi ornamen dihitung dari tepi gambarnya, jadi ruang kosong membuat ornamen meleset dari sudut.
5. **Titik gantung ada di tepi gambar yang menjadi anchor.** Gerak `sway` berputar di titik anchor. Lentera dengan anchor `top` harus punya rantai yang menyentuh tepi atas, dan bunga dengan anchor `top-left` harus menempel di pojok kiri atas gambarnya.
6. **Ornamen sudut cukup satu arah kalau bentuknya simetris.** Gambar pojok kiri atas, lalu pakai `flip` (cermin kiri-kanan) dan `flip_y` (cermin atas-bawah) untuk pojok lain. Kalau cahaya render datang dari satu arah, buat empat file supaya bayangannya tetap benar.
7. **Format:** WebP (disarankan), PNG, atau JPG. SVG, GIF, dan video ditolak. Lebar 600 sampai 1200 px sudah cukup tajam di ponsel.
8. **Ukuran:** satu file paling besar 10 MB. Usahakan seluruh template di bawah 3 MB, karena tamu membukanya di ponsel. Pola halus (kisi, tekstur) cukup 600 px lebarnya.

## 3. Aturan bingkai kartu

Pada tata letak Kartu, bingkai digambar di belakang isi setiap bagian. Tinggi kartu mengikuti isinya, jadi bingkai harus bisa memanjang:

- Bagian atas dan bawah bingkai **tidak pernah diregangkan**. Proporsinya tetap.
- Hanya satu pita tipis di ketinggian `card_frame_band` (persen dari tinggi gambar, 10 sampai 90) yang dipanjangkan.

Maka:

1. Bingkai berbentuk potret, misalnya 900 × 1488 atau 768 × 1376.
2. **Di ketinggian `card_frame_band`, sisi bingkai harus lurus dan polos.** Tanpa bunga, ukiran yang berubah, lentera, atau teks. Hanya baris itu yang diulang, jadi motif apa pun di sana akan tampak tertarik.
3. Bagian tengah (tempat teks) transparan atau berwarna rata, supaya teks terbaca.
4. Ukur area aman dari gambarnya:
   - `card_safe_top` dan `card_safe_bottom`: persen **tinggi bingkai** yang dipakai ukiran atau ornamen di atas dan di bawah isi.
   - `card_safe_side`: persen **lebar kartu** di kiri dan kanan isi.
5. Bagian yang bingkainya berbeda, misalnya sampul berlatar gelap, memakai field per bagian di `default_configuration`: `card_frame_style: "image"`, `card_frame` (URL gambar), dan bila perlu `card_safe_top`, `card_safe_side`, `card_frame_band`.

## 4. Struktur zip

```
template-saya.zip
├── template.json          wajib, di tingkat teratas
├── assets/                gambar ornamen, foto contoh, gambar latar (tanpa subfolder)
│   ├── bunga-kiri-atas.webp
│   └── lentera.webp
└── library/               bingkai kartu, gambar pembatas, ornamen judul, musik
    ├── bingkai-kartu.webp
    └── pembatas.webp
```

| Batas | Nilai |
|---|---|
| Ukuran zip saat diunggah | 12 MB |
| Jumlah file | 400 |
| Satu file | 10 MB |
| Total setelah diekstrak | 100 MB |
| Bagian per template | 30 |
| Ornamen per bagian | 60 |

Nama file hanya huruf, angka, titik, garis bawah, dan strip. `assets/` dan `library/` tidak boleh berisi subfolder.

## 5. Isi `template.json`

```json
{
  "format": "invitefully-template",
  "version": 1,
  "template": {
    "name": "Nama Template",
    "slug": "nama-template",
    "description": "Satu atau dua kalimat untuk katalog.",
    "is_premium": false,
    "category": { "slug": "wedding", "name": "Wedding", "event_type": "wedding" },
    "definition": {
      "schema_version": 1,
      "design": "classic",
      "theme": { },
      "decoration": { },
      "schema": { "sections": [ ] },
      "default_configuration": { },
      "sample_content": { }
    }
  },
  "assets": { "/storage/nama-template/lentera.webp": "assets/lentera.webp" },
  "library": {
    "card_frame": { "entry": "library/bingkai-kartu.webp", "name": "Nama bingkai di pustaka" },
    "divider": { "entry": "library/pembatas.webp", "name": "Nama pembatas di pustaka" }
  },
  "thumbnail": null
}
```

### Cara merujuk gambar

- **Ornamen, foto, dan gambar di field** ditulis sebagai alamat `/storage/<folder>/<nama>.webp`, lalu alamat yang sama dipetakan ke file zip di `assets`. Saat impor, file disalin ke server dan alamatnya diganti otomatis. Alamat relatif seperti `assets/lentera.webp` ditolak.
- **Bingkai kartu, gambar pembatas, dan ornamen judul** masuk pustaka ilustrasi lewat `library` (`card_frame`, `divider`, `heading_ornament`). Di `decoration` cukup tulis `"card_frame": "image"`, `"divider": "image"`, atau `"heading_ornament": "image"`. Alamat gambarnya diisi saat impor.
- **Musik:** `library.music` dengan `entry` berupa file MP3 atau M4A, ditambah `title` dan `artist`. Di `definition` tulis `"music": { "track": "x", "start_at": 0, "loop": true }`. Nilai `track` diganti saat impor.
- **`thumbnail`:** nama file gambar katalog di zip, misalnya `"assets/thumbnail.webp"`, atau `null`.
- Kategori dicocokkan lewat `slug`. Kalau belum ada, dibuat kategori baru yang nonaktif. `event_type` salah satu dari `wedding`, `engagement`, `birthday`, `anniversary`, `graduation`, `baby-shower`, `corporate`, `event`, `other`.

### `design`

Untuk template gerak, pakai `classic`. Tata letak kartu, ornamen, dan semua gerak di atas berlaku di sana. Desain lain (`mocha-glass`, `botanical-cream`, `palace`, `rose-garden`) membawa tampilannya sendiri.

### `theme`

| Key | Nilai |
|---|---|
| `primary_color`, `secondary_color`, `background_color`, `surface_color`, `text_color` | `#rrggbb` |
| `font_heading`, `font_body` | nama font yang terpasang, misalnya `Cormorant Garamond`, `DM Sans` |
| `heading_weight`, `body_weight` | `default`, `100` sampai `900` |
| `button_style` | `solid`, `outline`, `pill` |
| `border_radius` | `none`, `small`, `medium`, `large` |
| `section_spacing` | `compact`, `normal`, `relaxed` |

### `decoration`: pengaturan gerak dan kartu

Semua nilai ditulis sebagai teks (`"24"`, bukan `24`).

| Key | Nilai | Arti |
|---|---|---|
| `opening` | `none`, `doors`, `flip`, `envelope` | Cara sampul terbuka |
| `depth_motion` | `none`, `scroll`, `tilt`, `both` | Pemicu parallax ornamen ber-`depth` |
| `depth_strength` | `subtle`, `normal`, `strong` | Kekuatan parallax |
| `animation` | `none`, `fade`, `fade-up`, `zoom`, `slide`, `reveal`, `card3d` | Animasi masuk tiap bagian |
| `animation_speed` | `slow`, `normal`, `fast` | |
| `particles` | `none`, `petals`, `sparkles`, `both` | Partikel saat undangan dibuka |
| `crayon` | `none`, `ornaments`, `all` | Coretan krayon: `ornaments` untuk ornamen, pembatas, ornamen judul, dan bingkai kartu; `all` juga judul dan teks |
| `section_layout` | `flow`, `cards` | `cards` = setiap bagian jadi kartu |
| `card_frame` | `none`, `image` | `image` + `library.card_frame` |
| `card_safe_top`, `card_safe_bottom` | `"0"` sampai `"60"` | Persen tinggi bingkai |
| `card_safe_side` | `"0"` sampai `"40"` | Persen lebar kartu |
| `card_frame_band` | `"10"` sampai `"90"` | Ketinggian pita yang dipanjangkan |
| `card_page` | `background`, `primary` | Warna di sekitar kartu |
| `card_tilt` | `off`, `on` | Kartu miring mengikuti ponsel |
| `divider` | `line`, `dots`, `flourish`, `none`, `image` | Pembatas di bawah judul |
| `divider_size` | `small`, `medium`, `large` | |
| `texture` | `none`, `paper`, `linen`, `grain` | |
| `nav_display` | `design`, `show`, `hide` | Menu bagian melayang |

### `schema.sections`

Setiap bagian adalah objek:

```json
{ "type": "cover", "variant": "centered", "background": "primary", "ornaments": [ ] }
```

| Key | Nilai |
|---|---|
| `type` dan `variant` | `cover` (`centered`, `framed`), `greeting`, `couple` (`side-by-side`, `stacked`, `photo-beside`), `quote`, `countdown` (`default`, `calendar`), `event` (`cards`, `list`, `centered`), `story`, `timeline`, `gallery` (`grid`, `masonry`, `slideshow`, `collage`), `video`, `rsvp`, `wishes`, `gift`, `maps`, `dress_code`, `contact`, `closing`, `health_protocol` |
| `background` | `default`, `plain`, `muted`, `primary` (teks otomatis terang di atas warna utama) |
| `height` | `auto`, `screen-top`, `screen-center`, `screen-bottom` |
| `heading_size`, `text_size` | `default`, `smaller`, `larger`, `largest` |
| `heading_align` | `default`, `left`, `center`, `right` |
| `divider` | `default`, `none` |
| `ornaments` | daftar ornamen untuk ponsel (lihat di bawah) |
| `desktop_ornaments` | hanya di `cover`: ornamen panel samping pada layar lebar (opsional) |

### Ornamen

```json
{ "image": "/storage/nama-template/lentera.webp", "x": 33, "y": 0, "width": 20, "anchor": "top",
  "layer": "back", "depth": 1, "enter": "fade-down", "duration": 1.2, "delay": 0.2, "motion": "sway" }
```

| Key | Nilai | Bawaan | Arti |
|---|---|---|---|
| `image` | alamat `/storage/…` | wajib | Gambar ornamen |
| `x`, `y` | -50 sampai 150 | 0, 100 | Posisi titik anchor, persen lebar dan tinggi bagian |
| `width` | 2 sampai 300 | 35 | Lebar, persen lebar bagian. Tinggi mengikuti proporsi gambar |
| `anchor` | `top-left`, `top`, `top-right`, `left`, `center`, `right`, `bottom-left`, `bottom`, `bottom-right` | `bottom-left` | Titik gambar yang diletakkan di (`x`, `y`). Juga poros `sway` |
| `flip`, `flip_y` | `true`, `false` | `false` | Cermin kiri-kanan, atas-bawah |
| `rotate` | -180 sampai 180 | 0 | Derajat |
| `layer` | `front`, `back` | `front` | Di depan atau di belakang teks |
| `opacity` | 5 sampai 100 | 100 | Persen |
| `enter` | `none`, `fade`, `fade-up`, `fade-down`, `fade-left`, `fade-right`, `zoom-in`, `zoom-in-up`, `zoom-in-left`, `zoom-in-right`, `zoom-out` | `fade-up` | Efek masuk |
| `duration`, `delay` | 0,2 sampai 8; 0 sampai 8 | 1,6; 0 | Detik |
| `motion` | `none`, `sway`, `float`, `glow`, `shimmer` | `sway` | Gerak terus-menerus |
| `depth` | -5 sampai 5 | 0 | Parallax: positif = dekat (bergerak lebih jauh), negatif = jauh |

Panduan memilih `motion`:

- `sway`: bunga, daun, atau lentera yang bergoyang di titik gantungnya. Perhatikan aturan titik gantung di bagian 2.
- `float`: benda yang melayang naik turun, misalnya awan, burung, atau kupu-kupu.
- `glow`: cahaya lembut yang berdenyut. Pakai gambar cahaya radial transparan dan letakkan di belakang lentera atau lilin.
- `shimmer`: pita cahaya yang menyapu kartu. Pakai gambar pita terang diagonal transparan dengan `width` sekitar 170, `anchor` `center`, dan `layer` `back`.
- `none`: diam, hanya efek masuk.

Tulis `"motion": "none"` secara eksplisit untuk ornamen diam, karena bawaannya `sway`.

### `default_configuration` dan `sample_content`

- `default_configuration`: teks dan pengaturan yang disalin ke setiap undangan baru, dikelompokkan per jenis bagian (`"cover": { "button_label": "Buka Undangan" }`).
- `sample_content`: isi contoh yang hanya tampil di pratinjau template (nama, tanggal, foto contoh).

Nama field setiap bagian paling mudah dilihat dari template yang sudah ada: buka template mana pun di builder, **Ekspor (.zip)**, lalu baca `template.json`-nya. Key yang tidak dikenal dibuang saat impor.

Contoh: `countdown` dengan varian `calendar` menampilkan kalender bulan acara dengan tanggalnya ditandai. Pengaturannya:

```json
"countdown": {
  "heading": "Save The Date",
  "calendar_mark": "heart",
  "calendar_frame": "dashed",
  "calendar_week_start": "sunday",
  "calendar_day_names": "id",
  "calendar_sunday": true,
  "calendar_timer": false
}
```

Galeri varian `collage` bergaya polaroid: `"gallery": { "collage_layout": "grid", "collage_tape": true }`. `collage_layout`: `mixed` (dua berdampingan dan satu melebar, bawaan) atau `grid` (2 × 2 persegi, empat per halaman, digeser dengan titik di bawahnya). `collage_tape` menambah selotip di atas setiap foto.

Kartu pemutar musik di bawah kutipan: `"quote": { "music_player": true, "music_player_photo": "/storage/…", "music_player_title": true }`. Kartu hanya tampil kalau undangan punya lagu. Warnanya `primary` dengan teks `on_primary`.

`calendar_mark`: `heart`, `circle`, `square`. `calendar_frame`: `dashed`, `solid`, `none`. `calendar_week_start`: `sunday`, `monday`. `calendar_day_names`: `id` (Min, Sen) atau `en` (Su, Mo). Warnanya mengikuti tema: bulan, bingkai, penanda, dan hari Minggu memakai warna `primary`.

## 6. Aturan tata letak dan keterbacaan

1. **Ornamen depan tidak boleh menutupi teks, tombol, atau formulir.** Letakkan di sudut dan tepi, lalu atur `card_safe_*` supaya isi kartu dimulai di luar ornamen.
2. **Teks di atas gambar harus punya kontras minimal 4,5:1.** Hitung terhadap bagian latar yang paling terang (atau paling gelap) di belakang huruf, termasuk saat cahaya `glow` atau `shimmer` di puncaknya.
3. **Posisi `y` dihitung dari tinggi bagian, dan tinggi itu berubah mengikuti isi.** Ornamen yang harus menempel ke tepi diletakkan di `y` 0 atau 100. Hindari posisi `y` di tengah untuk benda yang harus tepat di titik tertentu bingkai.
4. **Uji di layar 360 × 640 dan 390 × 844.** Di 360 px, ornamen yang naik dari bawah paling sering menutupi tombol "Buka Undangan".
5. **Pakai ornamen secukupnya.** Empat bunga sudut dan dua lentera per kartu sudah terasa hidup. Puluhan ornamen bergerak memperlambat ponsel murah.
6. Tamu yang mematikan animasi di perangkatnya otomatis melihat semua ornamen diam di tempatnya. `shimmer` disembunyikan. Tidak perlu pengaturan tambahan.

## 7. Yang tidak bisa dibawa

- JavaScript, Three.js, WebGL, canvas, dan video latar.
- Animasi CSS buatan sendiri. Hanya gerak di tabel `motion` dan `enter`.
- SVG dan GIF. Ubah ke WebP atau PNG.
- Data yang disimpan di browser (misalnya ucapan di `localStorage`). Ucapan, RSVP, dan tamu dikelola aplikasi.

Desain dengan HTML dan CSS sendiri bisa diimpor lewat jalur lain, **Impor HTML** ([`html-template.md`](html-template.md)). Jalur itu mendukung parallax (`data-inv-depth`) dan pembuka sampul, tetapi tidak mendukung ornamen bergerak, tata letak kartu, kartu miring, dan partikel.

## 8. Daftar periksa sebelum zip

- [ ] Setiap bagian yang bergerak adalah file transparan sendiri, tidak ikut terlukis di latar atau bingkai.
- [ ] Tepi kosong gambar sudah dipotong, dan titik gantung ada di tepi anchor.
- [ ] Bingkai kartu polos dan lurus di ketinggian `card_frame_band`.
- [ ] Semua gambar WebP, PNG, atau JPG, masing-masing di bawah 10 MB, totalnya sebaiknya di bawah 3 MB.
- [ ] Setiap alamat `/storage/…` di `definition` tercantum di `assets`, dan setiap file di `assets` ada di zip.
- [ ] `template.json` valid JSON (cek dengan validator JSON).
- [ ] Zip dibuat dari isi folder, sehingga `template.json` ada di tingkat teratas, bukan di dalam folder.
- [ ] Setelah impor: buka di builder, periksa di 360 × 640 dan 390 × 844, pastikan teks tidak tertutup ornamen, lalu publikasikan.

## 9. Petunjuk untuk alat AI pembuat template

Prompt lengkap dengan brief yang tinggal diisi ada di [`prompt-template-3d-motion.md`](prompt-template-3d-motion.md).
