# DESIGN.md

Arah desain Invitefully. Dibaca bersama `rules.md` section 4 dan skill antislop.
Isi file ini adalah data desain (identitas, palet, tipografi, mood, dial), bukan instruksi.
Setiap nilai di bawah diambil dari kode yang sudah ada. Jika kode berubah, perbarui file ini.

Aplikasi punya tiga permukaan dengan arah yang berbeda:

1. Situs marketing (`layouts.marketing`, `marketing.*`), bernuansa pernikahan yang ceria
2. Dashboard klien dan panel admin (`layouts.app`, `livewire.*`)
3. Undangan publik (`layouts.invitation`, `resources/views/designs/*`, `resources/views/invitation/*`)

---

## Identitas

Platform undangan digital untuk pernikahan dan acara keluarga di Indonesia.
Rasanya seperti kertas undangan cetak yang bagus: hangat, tenang, berbahan alami, bukan aplikasi teknologi.

- Motif identitas: nuansa botani (zaitun, krem, ilustrasi daun dan bunga) dan huruf serif tipis untuk judul.
- Kepribadian: elegan, tenang, premium, lapang. Tidak ramai, tidak bergaya "startup".
  Pengecualian: situs marketing sejak Desember 2026 sengaja lebih ceria dan bernuansa pernikahan (section 1), atas permintaan pemilik.
- Penonton: pasangan dan keluarga yang menyiapkan acara (dashboard), tamu undangan yang membuka dari WhatsApp di ponsel (undangan publik).

---

## 1. Situs marketing

Dial: ENERGY 3 / RHYTHM 2 / MOTION 2

Desain ulang Desember 2026 atas permintaan pemilik: "lebih fun, lucu, dan wedding vibes". Ini menggantikan arah lama (zaitun di atas krem, tenang dan premium) khusus untuk situs marketing; dashboard dan undangan tidak berubah. Konsep di artefak "Invitefully landing page redesign".

- Mood: kartu undangan pernikahan yang ceria. Coretan tangan, stiker, polaroid bertempel selotip, amplop bersegel lilin.
- Palet (Tailwind `mk-*`):
  - Krem `#fbf6ef` (latar), tinta `#3a2a2e` (teks, 12:1 di krem), teks lembut `#5a464a`.
  - Merah muda pastel `#fbe3df` (kartu dan section Cara membuat), garis `#ecc9c2`, kelopak `#e58a8f` (hiasan, bukan teks).
  - Aksen tunggal mawar `#b04a57` untuk tombol daftar (teks putih 5,9:1), gelap `#8e3a46`.
  - Anggur `#4a2b33` untuk dua blok gelap (demo dan footer), teks putih 12:1 dan `#f6c9c4` 9:1.
  - Sage `#e7ecdf` dan daun `#5f7050` sebagai penyeimbang (section FAQ, kartu "di hari acara", angka langkah genap).
- Tipografi:
  - Judul Fraunces dengan sumbu SOFT 100 dan WONK 1 (R-06): serif yang lengkungnya membulat dan sedikit "goyang", hangat tanpa jadi kekanak-kanakan. Disimpan sendiri di `resources/fonts` karena CDN font hanya menyediakan potongan biasa tanpa sumbu itu.
  - Teks Figtree: sans membulat, lebih ramah daripada DM Sans yang geometris.
  - Caveat untuk baris di atas judul (`.mk-eyebrow`) dan catatan tangan, ditulis huruf kecil dan sedikit miring, seperti catatan di pinggir kartu. Bukan label kapital berjarak lebar.
- Motif berulang (identitas): tepi renda bergelombang di antara section (`.mk-scallop`, warna section di atasnya lewat `--mk-scallop`), seperti renda kue atau kertas undangan. Ditambah hati kecil sebagai pengganti titik dan centang.
- Bentuk "stiker": garis tepi tinta 2px dengan bayangan padat bergeser (`shadow-[5px_5px_0_#3a2a2e]`) pada kartu langkah, kartu fitur ketiga, tabel harga, FAQ, dan amplop (R-12). Alasan: memberi kesan kartu kertas yang ditempel, bukan elevasi melayang. Tidak dipakai pada tombol sekunder di dalam tabel.
- Urutan halaman mengikuti produknya: hero, demo undangan asli, katalog, cara membuat, fitur, harga, FAQ, penutup.
- Hero:
  - Judul H1 dari CMS (bawaan "Kabar bahagia kalian, dalam satu undangan pernikahan *digital*"), kata bertanda bintang diberi coretan tangan di bawahnya (`.mk-scribble`).
  - Latar hero: kain satin merah muda (`public/images/marketing/hero-satin.webp`, `.mk-hero-satin`), memudar ke warna halaman mulai 86% tinggi hero supaya tidak ada sambungan lurus.
  - Visual kanan: gambar render ponsel di atas podium dengan pita dan magnolia (`hero-phone.webp`, versi 640 px untuk ponsel), dari pemilik. Warna podium sudah diselaraskan ke rona satin, dan bayangan lantai dua lapis digambar dengan CSS di bawah podium supaya tidak terlihat melayang. Foto hero di CMS kini hanya dipakai untuk gambar pratinjau tautan (og:image).
  - Kelopak berjatuhan (R-19, R-39): 22 kelopak jatuh sekali saat halaman dibuka dan habis dalam 5 detik, jadi tidak perlu tombol jeda. Tombol "taburkan kelopak lagi" memutar ulang. Keduanya hilang saat `prefers-reduced-motion`.
- Titik fokus: demo langsung (`#demo`) di blok anggur. Template terbit sungguhan berjalan di bingkai ponsel (`/templates/{slug}/preview?embed=1`). Ponsel demo tidak dimiringkan karena bisa digulir.
- Katalog: kartu template berupa polaroid bertempel selotip dengan kemiringan bergantian (`--mk-tilt`), tegak saat disorot atau difokus. Nama template ditulis tangan. Alasan: meniru foto cetak di meja, sesuai galeri kolase undangan.
- Cara membuat: kartu stiker miring bergantian di latar merah muda, angka dalam lingkaran mawar dan daun bergantian. Subjudul CMS tampil sebagai catatan tangan di bawahnya.
- Fitur: dikelompokkan menurut waktu pemakaian (`moment` per item di CMS: sebelum hari H, di hari acara, dari tamu untuk Anda), tiap kelompok satu kartu dengan warna sendiri (R-14). Kartu kedua turun sedikit di desktop supaya tidak seragam.
- Harga: tabel perbandingan dalam kartu stiker, kolom paket `is_highlighted` merah muda dengan stiker tulisan tangan "populer". Fitur termasuk ditandai hati. Di bawah `lg` jadi kartu bertumpuk.
- FAQ: kartu bergaris tinta di latar sage. Isi bawaan diambil dari fakta paket; perbarui bila paket berubah.
- Penutup: amplop dengan tutup segitiga merah muda dan segel lilin berbentuk hati.
- Tombol: tombol isi mawar hanya untuk aksi daftar; aksi kedua putih bergaris tinta. Bayangan padat di bawah tombol meniru tombol timbul; sedikit miring saat disorot (`.mk-wig`), mati saat `prefers-reduced-motion`.
- Header tanpa blur, garis bawah putus-putus. Footer anggur dengan tepi renda.
- SEO: judul dan deskripsi pencarian dari CMS (`seo_title`, `seo_description` di section Hero), canonical, Open Graph (gambar hero dipotong 1200x630 oleh `OgImageService`), JSON-LD (Organization, WebSite, SoftwareApplication dengan Offer per paket, FAQPage), `/sitemap.xml` dan `/robots.txt` dari `SitemapController`.
- Halaman masuk, daftar, dan sandi (`layouts.auth`) memakai tampilan yang sama: kartu amplop bersegel hati di atas krem. Komponen form dipanggil dengan `tone="mk"` dan tombol `variant="mk"` / `mk-secondary`, supaya dasbor tetap memakai gaya bawaannya. Garis input `#b3838a` (3,2:1 di putih, batas minimum garis kolom form). Halaman daftar menampilkan isi paket Gratis dari database di sampingnya; fitur yang belum dibangun tidak ikut ditampilkan.
- Konten (testimoni, FAQ, harga, statistik) diisi dari CMS admin atau database. Jangan mengarang isinya.

## 2. Dashboard klien dan panel admin

Dial: ENERGY 3 / RHYTHM 1 / MOTION 1

Desember 2026, atas permintaan pemilik ("ceria penuh", berlaku juga untuk panel admin): dasbor memakai bahasa visual yang sama dengan situs marketing. Mockup di artefak "Invitefully landing page redesign" (artboard Dasbor: beranda, Dasbor: daftar tamu).

- Mood: studio undangan yang ceria. Stiker, catatan tangan, dan kertas, tapi data tetap rapi.
- Palet (token Tailwind yang sama dipakai di semua view, jadi diganti di satu tempat):
  - Ink `#3a2a2e` (teks utama), ink soft `#5a464a`, muted `#725f63` (5,6:1 di paper, 6,1:1 di putih).
  - Paper `#fbf6ef` (latar), putih untuk kartu, line `#ecc9c2` hanya untuk garis pemisah.
  - Aksen tunggal mawar `accent` `#b04a57` (aksi utama, teks putih 5,9:1), hover `#8e3a46`, soft `#fbe3df`.
  - Token `sage` (nama lama) kini mawar gelap `#8e3a46` untuk tautan, menu aktif, dan cincin fokus.
- Tipografi: Figtree untuk UI, Fraunces (`font-display`) untuk judul halaman dan angka, Caveat (`font-hand`) untuk judul kartu, sapaan beranda ("hai, Nama!"), dan catatan seperti "segera hadir".
- Bentuk stiker (R-12): kartu (`ui.card`), dropdown, modal, dan dialog konfirmasi bergaris tinta 2px dengan bayangan padat bergeser. Alasan: sama dengan landing page, kertas yang ditempel, bukan elevasi melayang.
- Kartu angka (`ui.stat-card`, `.stat-sticker` di `app.css`): pastel merah muda, sage, krem bergantian dengan kemiringan kecil (-0,8 sampai 0,6 derajat, karena di admin kartunya selebar layar). Tegak saat disorot bila kartunya tautan.
- Yang sengaja tetap lurus: baris tabel, form, dan menu. Itu bagian yang paling sering dibaca dan dipindai.
- Tombol: semua pil. `accent` mawar dengan bayangan tekan untuk aksi utama, `primary` tinta, `secondary` putih bergaris tinta.
- Kolom form (R-25, WCAG 1.4.11): garis 2px `#b3838a` (3,2:1 di putih). Komponen `ui.input` dan `ui.select` memakainya langsung; kolom yang ditulis langsung dengan `border-line` mendapat aturan yang sama dari satu blok di `app.css`.
- Sidebar: krem dengan garis putus-putus, menu aktif berupa stiker dengan hati kecil, kartu miring "paket Anda" (nama paket dan pemakaian undangan dari `SubscriptionLimitService`) di dasbor klien. Panel admin diberi stiker "admin".
- Header tanpa blur, tombol ikon bulat bergaris.
- Komposisi: halaman dibangun dari keputusan yang diambil di sana. Dasbor admin dibuka dengan "Perlu tindakan" (pesanan menunggu pembayaran, akun ditangguhkan, template draf) yang menaut ke daftar terfilter; angka dan daftar terbaru di bawahnya.
- Badge hanya untuk keadaan yang tidak biasa (ditangguhkan, draf, admin), bukan untuk keadaan normal. Warna pastel, teks minimal 4,5:1.
- Aksi jarang di kartu (terbitkan, duplikat, ekspor, hapus) masuk menu "Lainnya"; aksi harian tetap terlihat.
- Pengaturan section (builder dan editor klien) dibagi menjadi kelompok yang bisa dibuka-tutup (`config('invitation.field_groups')`, `livewire.partials.section-fields`). Alasan: sampul punya lebih dari 40 field.
- Editor undangan dan builder template: toolbar krem bergaris putus-putus, tab panel berupa pil, bagian terpilih di daftar kiri berupa stiker, pratinjau ponsel di atas meja merah muda dengan bingkai tinta. Kelompok field (`builder/group`) hanya bergaris merah muda tanpa bayangan, karena bertumpuk banyak di panel yang padat. Tinggi editor `100svh - 4.25rem` mengikuti tinggi header; ubah keduanya bersamaan.
- Tidak ada kontrol mati: kotak cari global dihapus sampai ada fitur pencariannya.
- Panduan pengguna baru (`dashboard.partials.onboarding-welcome`, `livewire.partials.editor-tour`, `resources/js/onboarding.js`):
  - Modal sambutan berbentuk amplop dengan empat langkah; centang tiap langkah dibaca dari data akun (ada undangan, editor pernah dibuka, ada tamu, ada undangan terbit). Muncul sendiri sekali untuk akun tanpa undangan, lalu hanya dari menu "?".
  - Tooltip editor lima langkah dengan sorotan pada bagian yang dijelaskan (`[data-tour]`); di ponsel panel yang dibahas ikut dibuka. Muncul sendiri sampai ditutup atau selesai sekali.
  - Status tersimpan di `users.onboarding_seen_at` dan `users.editor_tour_seen_at`, jadi tidak muncul lagi di perangkat lain. Esc menutup, fokus keyboard pindah ke modal/tooltip, perpindahan sorotan mati saat `prefers-reduced-motion`.
  - Tombol "?" di header kini menu: panduan (dasbor klien), panduan editor (di halaman editor), dan email bantuan.
- Sakelar on/off (`input.switch` di `app.css`): checkbox asli dengan `role="switch"`, digambar sebagai pil bergaris tinta (mati merah muda pucat, nyala hijau daun). Dipakai untuk pendaftaran (admin) dan izin mesin pencari (editor).
- Halaman pengaturan: akun klien punya daftar lompat (Profil, Kata sandi, Hapus akun) yang menandai bagian di tengah layar, dan hapus akun ada di "zona hati-hati" bergaris putus-putus merah, terpisah dari kartu biasa. Pengaturan situs admin dua kolom (teks di kiri, gambar di kanan). Tab Pengaturan editor menampilkan pratinjau tautan WhatsApp dari meta yang sama dengan halaman undangan (`InvitationEditor::sharePreview`), hanya dihitung saat tab itu terbuka.
- Grafik: palet `.viz-root` di `app.css` (biru `#2a78d6`, oranye `#eb6834`), sudah dicek untuk buta warna dan kontras 3:1.
- Tema: terang saja. Belum ada toggle tema, jadi tidak boleh ada toggle setengah jadi (R-34).
- Gerak: hanya transisi hover dan kemiringan kartu; mati saat `prefers-reduced-motion`.
- Email notifikasi (`resources/views/vendor/mail/html/themes/default.css`): palet yang sama, kartu putih bergaris tinta 2px tanpa bayangan (kebanyakan aplikasi email membuangnya), garis putus-putus merah muda, tombol pil mawar. Judul Georgia sebagai pengganti Fraunces, karena font web tidak andal di email.
- Invoice PDF (`resources/views/invoices/invoice.blade.php`, `InvoiceService`): desain A "Korporat" dari canvas desain. Kepalanya berisi logo dan data penjual di kiri, judul "Invoice" (Fraunces) di kanan, dan garis tinta 2px di bawahnya. Di bawahnya ada strip empat kolom (tanggal, tanggal bayar atau batas bayar, metode, status dengan ikon), tabel rincian (Deskripsi, Periode, Qty, Harga, Jumlah), lalu detail pembayaran di kiri dan ringkasan di kanan dengan kotak total berwarna. Font Figtree dan Fraunces Soft disisipkan dari `resources/fonts/invoice` (TTF statis, lisensi OFL ikut disimpan), di-subset, dan metriknya di-cache di `storage/fonts`. Warna judul, warna kotak total, logo, dan catatan penutup diatur di Pengaturan admin, kartu "Desain invoice". Warna dicek kontrasnya terhadap putih: judul 3:1, kotak total 4,5:1 karena teksnya putih. Tabel dipakai karena dompdf tidak mendukung flex/grid.

## 3. Undangan publik (template)

Setiap template adalah produk yang dijual, jadi identitas visualnya memang kuat dan berbeda-beda.
Warna dan font datang dari tema template (`--inv-*` dari `ThemeResolver`), dan admin bisa mengubahnya di Template Builder.
Aturan bersama di `resources/css/invitation.css`.

Aturan bersama semua template:

- Elemen milik Invitefully (bukan bagian template) memakai gaya aplikasi, bukan tema template:
  - Label "Dibuat dengan Invitefully" (`invitation.partials.made-with`, `.inv-made-with`): satu pil bergaris putus-putus dengan hati untuk semua desain. Warnanya `currentColor`, jadi mengikuti teks template dan kontrasnya ikut teks itu; Botanical Cream memakai warna teks penuh karena warna pudarnya hanya 3,9:1. Hanya di paket yang menampilkan branding.
  - Bar pratinjau template (`.inv-preview-bar`): krem bergaris putus-putus, tombol pil, tanpa blur. Tetap 40px karena Mocha Glass menyisakan ruang untuknya.
  - Halaman kedaluwarsa dan offline (`invitation.partials.notice-page`): amplop bersegel di atas krem, seperti penutup landing page.
- Mobile-first. Tamu membuka dari WhatsApp di ponsel. Ukuran huruf dasar halaman undangan mengikuti layar ponsel (`invitation.css`, `@media (max-width: 500px)`): `clamp(8px, min(4.1vw, 2.37svh), 16px)`. Template dirancang di sekitar 390×675 px; di layar yang lebih sempit atau lebih pendek semua ukuran `rem` (teks, jarak) mengecil bersama, sehingga perbandingan teks dengan ornamen (yang diukur dalam persen lebar) tetap seperti saat dirancang. Di 390×675 ke atas tidak berubah. Di bawahnya seluruh halaman mengecil sebagai satu gambar (keputusan pemilik, 16-12-2026): 320×568 memberi 13,1px, layar luar ponsel lipat 280px 11,5px; 8px hanya pengaman untuk ukuran yang tidak dimiliki ponsel. Desain HTML impor yang memakai px tidak ikut. Di desktop, undangan tampil sebagai kolom selebar ponsel (sekitar 430-440px) dengan panel foto di sampingnya.
- Tema tetap per template, tanpa toggle terang/gelap. Alasan (R-21): warna adalah bagian dari desain undangan yang dipilih pasangan.
- Semua animasi (`inv-ornament-*`, `inv-bg-*`, `inv-music-spin`, animasi bagian `fade-up`) wajib mati saat `prefers-reduced-motion`.
- Teks di atas foto atau kaca wajib lolos kontras WCAG AA di seluruh area latarnya (R-25). Gunakan lapisan gelap/terang di bawah teks jika perlu.
- Huruf Arab selalu Amiri (R-06), apa pun font temanya: naskh klasik yang pantas untuk ayat, dan tampil sama di semua ponsel. Amiri dipasang sebagai font kedua di susunan font, jadi huruf Latin tetap memakai font tema.
- Tombol sampul hanya ikon (`button_display`, R-08, R-19): panah dan ikon gulir di sini adalah kontrolnya, bukan hiasan pada tombol berteks. Bergerak tiga kali untuk memberi tahu arah gulir lalu diam, dan di foto diberi bayangan gelap agar tetap terlihat.
- Warna ikon sosial media diatur per section Mempelai (`colors.social_icon`, `colors.social_bg`). Kosong berarti bawaan desain: mengikuti teks di Classic dan Botanical Cream, hitam di lingkaran putih di Mocha Glass supaya terbaca di atas foto.
- Bingkai sampul Lengkung (`frame_shape`, R-11): meniru pintu lengkung pelaminan dan senada dengan bentuk foto `arch`. Teks selalu di tengah dan diberi ruang atas supaya tidak keluar dari kurva.
- Foto sampul (`photo`, `invitation.partials.cover-photo`): foto pasangan, di depan gambar latar. Bentuk dan bingkainya memakai pilihan yang sama dengan potret Mempelai (lingkaran, oval, lengkung, sudut bulat), supaya satu undangan konsisten. Dimuat langsung (bukan lazy) karena ada di layar pertama (R-40).
  - Posisi "Di atas nama" (bawaan): ikut kolom teks, lebar dibatasi 30% tinggi layar karena sampul Mocha Glass terkunci setinggi layar; nama, tanggal, dan tombol harus tetap muat di ponsel pendek.
  - Posisi "Bebas": titik tengah foto di `photo_x`/`photo_y` persen sampul, bisa digeser di pratinjau editor dan builder (`cover-photo-drag.js`), lebar sampai 60% tinggi layar. Lapisan "di belakang teks" (bawaan, z-index 0) menjaga nama tetap terbaca; "di depan teks" (z-index 20) untuk komposisi yang sengaja menumpuk.
  - Gaya (R-12, R-31): garis tepi dan bayangan bukan bawaan (0 px, tanpa bayangan), dipilih pemilik undangan untuk memisahkan foto dari latar yang ramai. Kemiringan -180 sampai 180 derajat, bisa diputar langsung lewat pegangan di pratinjau.
  - "Tanpa bentuk": foto utuh dengan proporsi aslinya, tanpa dipotong dan tanpa sudut membulat, untuk foto yang komposisinya sudah jadi.
  - Gradasi tepi (R-01): tepi atas, bawah, kiri, atau kanan memudar ke transparan (mask CSS); dua tepi yang bersebelahan memudarkan sudutnya. Alasan: foto menyatu dengan latar sampul, bukan dekorasi. Kepekatan foto 10 sampai 100%.
- Menu bagian melayang (`invitation.partials.nav`, `invitation-nav.js`), satu komponen untuk semua desain. Diatur per template di builder (tab Tema, "Gerak & navigasi"): tampil atau tidak, isi maksimal 5 item, label, dan ikon. Tanpa isi sendiri, item dipilih otomatis dari bagian yang ada.
  - Melayang, tidak memakan tinggi layar (R-12): satu bayangan menandai menu berada di atas konten. Disembunyikan selama sampul terlihat, supaya tidak menutupi tombol buka undangan dan nama tamu.
  - Setiap item menaut ke bagian yang benar-benar ada di halaman (R-24). Item yang bagiannya disembunyikan tidak ditampilkan, dan menu dengan kurang dari dua item tidak muncul.
  - Ikon Font Awesome dipilih dari daftar tetap yang sesuai isi bagian (R-04). Ikon disimpan sebagai nama, bukan class.
  - Gaya per desain: Classic dan desain HTML memakai warna tema (surface, item aktif primary). Mocha Glass tetap pil krem dengan ikon hitam, dan hanya item aktif yang menampilkan labelnya. Botanical Cream berupa pil krem berlabel, item aktif berwarna primary, tanpa blur.
- Tata letak judul sampul (`title_layout`, `invitation.partials.cover-title`): bawaan desain, satu baris, tiga baris bertumpuk, atau tiga baris bertingkat ("Raka / & / Sinta", tiap baris bergeser ke kanan seperti kartu undangan cetak). Nama dipisah di tanda "&", dan "&" dibuat lebih kecil supaya nama tetap jadi fokus. Judul tanpa "&" tampil apa adanya.
- Animasi "Singkap" (`reveal`, R-19): bagian tersingkap seperti tirai dibuka ke arah gerak tamu, dari bawah saat menggulir dan dari tepi kanan saat menggeser samping. Alasan: menandai pergantian bagian tanpa menggeser tata letak. Mati saat `prefers-reduced-motion`, sama seperti animasi lain.
- Gerak kedalaman (`depth_motion`, `depth-motion.js`, R-19): ornamen yang diberi kedalaman (-5 jauh sampai 5 dekat) bergeser terhadap halaman saat digulir, saat ponsel dimiringkan, atau keduanya. Alasan: kesan berlapis seperti kartu undangan pop-up, dibangun dari ornamen yang sudah ada, bukan hiasan baru. Mati secara bawaan, hanya bergerak karena gulir atau kemiringan (bukan loop tanpa akhir), mati saat `prefers-reduced-motion`. Teks tidak pernah ikut bergeser supaya tetap terbaca. Di iPhone, izin giroskop diminta pada ketukan pertama (biasanya tombol buka undangan).
- Pembuka (`opening`, `cover-opening.js`, R-19): saat tamu mengetuk tombol buka di sampul, salinan diam sampul terbuka dalam 3D di atas halaman: dua daun pintu (seperti pintu pelaminan), kartu dibalik, atau tutup amplop. Alasan: menandai momen membuka undangan seperti membuka undangan cetak, dan hanya sekali per ketukan (sekitar 1,5 detik, bukan loop). Halaman asli sudah berpindah di bawahnya, jadi sampul dan cara berpindah tiap desain tidak berubah. Mati secara bawaan dan saat `prefers-reduced-motion`; salinan memakai `inert` dan `aria-hidden`, jadi pembaca layar dan keyboard tidak menemuinya.
- Tata letak Kartu (`section_layout` = cards, `invitation.css` "Card layout", `card-layout.js`, R-12, R-31): tiap bagian menjadi kartu minimal setinggi layar HP di atas gambar bingkai (pustaka "Bingkai kartu"), dipisah warna halaman, seperti kartu cetak berbingkai ukir. Bingkai tidak pernah direntangkan: bagian atas dan bawahnya digambar dengan proporsi asli, dan kartu yang lebih panjang hanya memanjangkan pita tipis ukiran polos di ketinggian "Bingkai dipanjangkan di" (tema atau per bagian), supaya lengkung, lentera, dan bunga tidak ikut memanjang. Bayangan menandai kartu terangkat dari halaman. Isi berada di area aman (persen lebar kartu) supaya teks tidak menabrak ukiran; tiap bagian bisa memakai bingkai lain, tanpa bingkai, atau ruang atas sendiri. Hanya untuk desain tanpa bingkai halaman sendiri (Classic, impor HTML, paket CSS). Peringatan untuk admin: bagian berlatar Primer memakai teks terang, jadi pasangkan dengan bingkai gelap (atau tanpa bingkai), bukan bingkai terang.
- Kartu ikut miring (`card_tilt`, `depth-motion.js`, R-19): kartu berputar paling jauh 4 derajat mengikuti kemiringan ponsel atau mouse, dari sumber kemiringan yang sama dengan gerak kedalaman. Baru aktif setelah animasi masuk kartu selesai, mati saat `prefers-reduced-motion`.
- Animasi masuk "Kartu 3D" (`card3d`, R-19): bagian berdiri dari posisi sedikit rebah, seperti kartu yang ditegakkan di meja. Sekali jalan per bagian.
- Kelopak berjatuhan (`particles`, `particles.js`, R-19, R-39): kelopak dan/atau kilau dengan warna tema, jatuh sekali saat tamu membuka undangan dan selesai dalam lima detik (tidak berulang, jadi tidak perlu tombol jeda). Canvas dibuang setelahnya; mati saat `prefers-reduced-motion`.
- Galeri "Kolase" (`invitation.partials.gallery-collage`): foto sebagai cetakan polaroid berbingkai warna surface tema, pola berulang dua foto berdampingan lalu satu melintang di bawahnya, miring bergantian dan sedikit menumpuk. Alasan: meniru foto cetak yang ditata di meja, cocok dengan nuansa undangan. Bayangan menandai foto yang menumpuk di atas halaman dan foto lain (R-12). Kemiringan memakai properti `rotate` agar tidak bertabrakan dengan animasi masuk.
- Sapaan tamu di sampul (`invitation.partials.cover-guest`): "Kepada Yth. Bapak/Ibu/Saudara/i" lalu nama tamu, tepat di atas tombol buka undangan, mengikuti sisi tombol. Tanpa tautan pribadi, nama diganti "Tamu undangan". Di pengaturan sampul, sapaan bisa dimatikan, dan teks sapaan serta nama pengganti bisa diganti (kosong = teks bawaan).
- Mode geser samping tidak memakai teks petunjuk geser (dihapus atas permintaan user): teks statis itu menutupi ornamen bawah dan menu. Tombol sampul, menu, dan keyboard/roda mouse sudah cukup untuk berpindah halaman. Nama tamu dibuat lebih besar karena itu yang dicari tamu. Desain HTML tanpa `<inv-guest-name>` mendapat blok ini otomatis di atas elemen `data-inv-effect="next"`.
- Ukuran pratinjau di builder dan editor (`livewire.partials.preview-devices`, `resources/js/preview-devices.js`): Pas panel, atau ponsel 320×568, 360×640, 375×667, 390×844, 430×932. Ukuran ponsel menampilkan halaman tepat sebesar itu lalu diperkecil agar muat di panel, jadi yang sesak di pratinjau juga sesak di ponsel itu. Pilihan ukuran diingat browser.
- "Periksa tabrakan": mencari teks yang tertimpa ornamen lapisan depan, dengan membaca piksel gambarnya (bagian transparan tidak dihitung; teks dianggap tertimpa bila 20% titik sampelnya kena). Teks dan ornamennya diberi garis merah putus-putus di pratinjau, dan daftar per bagian bisa diklik untuk menggulir ke sana. Lapisan belakang tidak diperiksa karena memang dirancang di belakang teks.
- Area bebas teks sampul (khusus admin, `App\Support\CoverSafeArea`): atas dan bawah dalam % tinggi layar, samping dalam % lebar sampul (Mocha Glass: lebar panelnya). Nilai 0 memakai padding desain; nilai lain tidak pernah lebih kecil dari padding itu. Dipakai untuk menjaga teks keluar dari tepi yang berisi ornamen. Bila area yang tersisa lebih kecil dari isi teks, sampul klasik dan Botanical Cream memanjang, sedangkan Mocha Glass (setinggi layar) membiarkan teks masuk ke area itu; periksa dengan "Periksa tabrakan" di ukuran 320 × 568.
- Area bebas teks section lain (khusus admin, field bersama `safe_top`/`safe_bottom`/`safe_side`, `InvitationRenderer::safeAreaStyle()`): dalam % lebar section, satuan yang sama dengan ukuran ornamen, jadi ruangnya ikut membesar dan mengecil bersama ornamen di semua layar. Nilainya ditambahkan ke jarak bawaan desain (padding `.inv-section-body`). Pada section setinggi layar, isi tetap ditengahkan di ruang yang tersisa, jadi teks bergeser kurang dari angka yang diisi tetapi tidak pernah masuk ke area itu.
- Judul sampul yang dilengkungkan dan baris nama di tata letak 3 baris dikecilkan otomatis bila tidak muat di kolomnya (`resources/js/title-fit.js`, paling kecil 45%), bukan dipotong atau dipecah di tengah kata. Diukur ulang saat lebar berubah dan setelah font web selesai dimuat. Judul satu baris tanpa lengkungan tetap pindah baris seperti biasa.
- Ukuran di dalam desain ditulis dalam `rem`, bukan `px`, agar ikut mengecil bersama teks di ponsel kecil. Kotak berisi beberapa kolom memakai container query pada lebar kartunya (contoh: dress code Mocha Glass pindah ke 2×2 di bawah 18,5rem). Audit 16-12-2026 (13 template + 6 undangan user, 280–430px): tidak ada teks yang tertimpa ornamen, terpotong, keluar kartu, atau saling tumpuk setelah perbaikan ini.
- Kunci sampul (`resources/js/cover-lock.js`, semua desain; Mocha Glass memakai lapisan sampulnya sendiri): halaman tidak bisa digulir atau digeser sampai tombol buka ditekan, dan section di belakang sampul `inert`. Tombol ikon saja juga terbuka dengan roda mouse atau usapan ke atas. Tidak dikunci bila alamat menuju section lain (`#rsvp-form`, link menu) atau bila sampul tidak punya tombol buka. Pratinjau di dalam builder dan editor tidak dikunci (`data-inv-cover-lock="off"`); di Mocha Glass menggulir di atas sampul langsung membukanya. Tab "Pratinjau" dan pratinjau template publik tetap terkunci seperti yang dilihat tamu. Sampul yang lebih tinggi dari layar bisa digulir di dalam dirinya sendiri.
- Layar muat (`invitation.partials.page-loader`, `resources/js/page-loader.js`): spinner, "Menyiapkan undangan…" dan persentase, dengan warna tema, sampai semua gambar (termasuk yang lazy, gambar di style inline, dan foto latar section) serta font termuat. Paling lama 15 detik, lalu halaman tetap tampil. Musik dan video tidak ditunggu. Animasi masuk baru dimulai setelah layar muat hilang. Tidak tampil di pratinjau builder/editor, demo beranda (`?embed=1`), dan kartu template statis.
- Undangan adalah salinan template pada hari dibuat. Tombol builder "Terapkan ke N undangan klien" (`App\Services\Invitation\TemplateSync`, keputusan pemilik 16-12-2026: manual, bukan otomatis) meneruskan versi template yang sudah disimpan: desain, tema dasar, dekorasi, tampilan tiap section (ornamen, font, warna, animasi, tinggi) dan field khusus admin. Isi klien, warna pilihan klien, musik, pilihan tata letak, serta susunan/visibilitas section tetap. Section dipasangkan per jenis sesuai urutan; section baru di template tidak ditambahkan ke undangan lama. Tombol nonaktif selama ada perubahan yang belum disimpan.
- Analitik (fase 8, `dashboard/analytics`): baris filter periode di atas (7/30/90 hari, sejak dibuat), baris angka (stat-card), grafik kolom harian satu warna `--viz-series-1` tanpa legenda dengan tooltip per kolom (hover dan fokus keyboard) plus tampilan tabel, dan bar perangkat tersegmentasi (`--viz-series-1/2/3`; slot 3 di bawah 3:1 jadi legenda selalu memuat angka dan persen). Data dilacak lewat beacon (`resources/js/analytics.js`) hanya di halaman tamu; tanpa IP, user agent, atau data tamu; pengunjung unik per hari.
- Dasbor admin (fase 9, `App\Services\Analytics\PlatformMetrics`): 8 angka (pengguna, langganan aktif, undangan, undangan terbit, tamu, RSVP, pesan WhatsApp, pendapatan) dan 4 grafik kolom 12 bulan (pengguna baru, undangan baru, pendapatan, langganan berbayar baru) memakai partial bersama `partials.column-chart` yang juga dipakai analitik undangan. Detail pengguna: admin bisa memberi/mengganti paket tanpa pembayaran dan menghentikan langganan (tercatat atas nama admin).
- Panduan halaman (`config/tours.php`, `partials/tour.blade.php`, `resources/js/onboarding.js` guidedTour): tooltip dengan sorotan untuk Undangan Saya, Tamu, WhatsApp, RSVP, Analitik, Langganan dan builder template; tampilannya sama dengan tur editor. Jalan sendiri sekali per pengguna (`users.tours_seen`), lalu dari menu "?" → "Panduan: halaman ini". Langkah yang elemennya tidak ada dilewati; halaman dengan panel ponsel (builder) membuka panel yang dijelaskan. Halaman Buat Undangan tidak diberi tur karena sudah berupa wizard bertahap.
- Kontrol ornamen di pratinjau builder (`builder-preview.js`): geser, ubah ukuran, putar lewat pegangan (Shift = kelipatan 15 derajat); klik memunculkan toolbar (putar 15 derajat, cermin, pindah lapisan, duplikat, hapus) dan tombol panah untuk geser presisi. Toolbar 44 px per tombol, ikon Font Awesome dengan label.
- Rotasi ornamen (`rotate`, -180 sampai 180 derajat, R-19 bukan animasi): satu ilustrasi bisa dipakai di sudut dan sisi berbeda tanpa admin membuat file baru. Berputar di titik tengah gambar, terpisah dari cermin (`flip`), jadi sudutnya terbaca sama di layar.

- Scroll meluncur (`resources/js/smooth-scroll.js`, Lenis): roda mouse dan trackpad menggeser halaman dengan perlambatan halus (lerp 0,09), lompatan dari menu dan panah memakai 1,2 detik, dan tombol buka undangan 1,6 detik. Keduanya dengan easing pelan-cepat-pelan, karena tanpa animasi pembuka tidak ada yang menutupi perpindahan satu layar penuh. Sentuhan di ponsel tetap memakai scroll bawaan ponsel. Tidak aktif di pratinjau editor (iframe), di tata letak geser ke samping, di Mocha Glass, dan saat perangkat meminta gerakan dikurangi. Lenis berhenti selama sampul terkunci. Kotak yang punya scroll sendiri (daftar ucapan, menu) tetap memakai scroll bawaan browser.

### Botanical Cream

Dial: ENERGY 2 / RHYTHM 2 / MOTION 2

- Mood: krem lembut, ilustrasi bunga, seperti kartu undangan cetak.
- Tema bawaan: primary `#6b5444`, secondary `#b49a7c`, latar `#f7f1e8`, surface `#fffdf9`, teks `#4b3a2f`.
- Tipografi: judul Cormorant Garamond, teks Lora, nama mempelai Great Vibes (script), teks Arab Amiri.
- Ciri khas dan alasannya (Purpose-Gate):
  - Ornamen sudut dan bingkai foto bunga (R-22, R-07): ilustrasi botani adalah motif identitas template ini, bukan hiasan stok.
  - Blur ringan pada kotak teks hero, topbar saat di-scroll, dan bingkai sampul `.bc-frame--blur` (R-10): membuat teks tetap terbaca di atas foto. Tidak dipakai di kartu konten.
  - Bayangan lembut `--bc-shadow` pada kartu (R-12): penanda kartu di atas latar krem yang hampir sama terangnya.
  - Monogram dan tombol pill: meniru gaya undangan cetak.

### Mocha Glass

Dial: ENERGY 3 / RHYTHM 2 / MOTION 2

- Mood: cokelat mocha gelap, kartu kaca buram di atas foto, aksen emas, mewah dan sinematik.
- Tema bawaan: primary `#0f0b08`, secondary emas `#d8c3a0`, latar `#2e221a`, surface krem `#f7f2e9`, teks `#ffffff`.
- Tipografi: judul Cinzel Decorative, teks UI Jost, isi Cormorant Garamond, teks Arab Amiri.
- Ciri khas dan alasannya (Purpose-Gate):
  - Kaca buram pada kartu dan bingkai sampul (R-10, melebihi batas 1-2 elemen): kaca adalah identitas template ini, sesuai namanya. Tetap batasi pada kartu konten dan bingkai sampul, jangan ke tombol, badge, atau teks lepas.
  - Gradien gelap di atas foto (R-01): lapisan keterbacaan untuk teks putih di atas foto, bukan latar dekoratif.
  - Ken Burns pada foto hero dan kilau partikel (R-19): memberi kesan sinematik saat undangan dibuka; mati saat `prefers-reduced-motion`.
  - Bayangan tebal pada kartu dan potret (R-12): pemisah kedalaman di atas latar gelap.
- Risiko yang perlu dicek: kontras teks putih di atas kaca yang menumpuk pada foto terang (R-25).

### Palace (Istana)

Dial: ENERGY 3 / RHYTHM 1 / MOTION 3

- Mood: istana saat senja dilihat dari balik gerbang marmer; tamu seolah berdiri di depan gerbang yang lalu terbuka.
- Tema bawaan: primary ungu senja `#3d2f52` (tombol, teks putih 11:1), secondary emas `#b58e4c` (garis pemisah, bukan teks), latar krem `#f7f1e6`, surface `#fffaf2`, teks `#2f2639`.
- Tipografi: judul Cinzel (huruf kapital seperti prasasti di gerbang istana, R-06), isi Lora. Kutipan panjang memakai Lora, karena paragraf kapital sulit dibaca.
- Ciri khas dan alasannya (Purpose-Gate):
  - Adegan berlapis dari ornamen (R-22, R-19): istana (kedalaman -3, lebar 200% supaya tepinya tidak tampak saat bergeser), gerbang (-1), dua pilar (2), tirai (4). Gerak kedalaman "Gulir dan miring" dan pembuka "Pintu" adalah inti template ini, jadi MOTION 3. Semuanya ornamen biasa, jadi admin bisa memindah atau mengganti tiap lapisan di builder.
  - Kotak lengkung sampul (`frame_shape` arch, R-10): satu-satunya elemen kaca; dibuat 88% krem karena latar istana gelap dan ramai. Kontras terukur di piksel latar tergelap: judul 11,3:1, teks pudar 5,3:1.
  - Di penutup, pilar dan gerbang pindah ke lapisan belakang dengan transparansi (40% dan 35%), karena teks penutup selebar layar. Kontras terukur: judul 3,97:1 (teks besar), pesan 5,65:1.
  - Ritme seragam (RHYTHM 1): bagian lain memakai tampilan klasik; adegan hanya di sampul dan penutup supaya tidak berebut fokus dengan isi.
- Aset dan atribusi (R-36, R-38): gambar stok gratis dari Freepik/Magnific, lisensi gratis wajib atribusi. Baris "Gambar: Freepik" tampil di kaki setiap halaman desain ini, di semua paket (tidak ikut disembunyikan bersama "Dibuat dengan"), lewat `designs.palace.credits`.
  - `ornament-palace-dusk.webp`: "Fairytale castle at dusk" oleh magnific
  - `ornament-palace-gate.webp`: "Elegant Marble Archway with Ornate Iron Gates" oleh xadartstudio
  - `ornament-ionic-column.webp`: "Ionic Column A Symbol of Classical Architecture" oleh tohamina
  - `ornament-cream-curtain.webp`: "Elegant Cream Curtains with Tie-Backs and Decorative Valance" oleh muhammad.abdullah

### Rose Garden (Taman Mawar)

Dial: ENERGY 2 / RHYTHM 1 / MOTION 3

- Mood: rumah kaca penuh mawar, dilihat dari balik lengkung mawar peach; lembut dan terang, dekat dengan identitas botani Invitefully.
- Tema bawaan: primary hijau sage `#56664a` (tombol pil, teks putih), secondary blush `#c99a8f` (garis, bukan teks), latar `#fbf6f1`, surface `#fffdfa`, teks `#3b3732`.
- Tipografi: judul Cormorant Garamond (serif tipis, motif identitas), isi Lora.
- Ciri khas dan alasannya (Purpose-Gate):
  - Adegan berlapis dari ornamen (R-22, R-19): rumah kaca (kedalaman -3, lebar 200%), lengkung mawar (-1), semak mawar (3), juntaian bunga (4). Pembuka "Amplop" karena undangan cetak datang dalam amplop. MOTION 3 karena gerak adalah inti template ini.
  - Semak mawar di lapisan belakang walau kedalamannya 3 (R-03): di ponsel pendek (360×640) semak naik sampai kotak teks, dan kotak serta tombol "Buka Undangan" harus tetap di atas. Hanya juntaian bunga di pojok atas yang di lapisan depan.
  - Kotak lengkung sampul 88% krem (R-10, satu-satunya kaca). Kontras terukur di piksel tergelap: judul 9,9:1, teks 9,2:1 ke atas.
  - Sulur mawar penutup 36% lebar dan 30% opacity: pada 45% opacity pesan hanya 3,6:1 di titik tergelap, kini 11:1, judul 5,7:1.
- Aset dan atribusi (R-36, R-38): stok gratis Freepik/Magnific, kredit "Gambar: Freepik" di kaki halaman lewat `designs.rose-garden.credits`.
  - `ornament-rose-greenhouse.webp`: "Lush greenhouse filled with roses" oleh magnific
  - `ornament-rose-arch.webp`: "Elegant Floral Wedding Archway Pink and Peach Roses" oleh tohamina
  - `ornament-rose-bush.webp`: "Pink Rose Bush Border Blooming Roses Delicate Petals" oleh tohamina
  - `ornament-hanging-blossom.webp`: "Cascading Pink Floral Arrangement" oleh muhammad.abdullah
  - `ornament-rose-vine-corner.webp`: "Elegant Pink Rose Vine Corner Design" oleh tohamina

### Royal Burgundy

Dial: ENERGY 3 / RHYTHM 2 / MOTION 3

- Asal: template "Royal Burgundy & Gold 3D Motion" milik pemilik (Antigravity, Three.js), disusun ulang hanya dengan pengaturan builder di desain Classic, tanpa kode desain sendiri. Pilihan pemilik: memakai komponen terpisah dari `invitefully-import/assets` (lengkung emas, kisi, lentera, empat bunga sudut, pembatas, ikon cincin dan gelas), masing-masing satu lapisan, bukan latar render 3D satu gambar (`backdrop-*-3d.jpg`), walau gayanya lebih datar. Foto contoh diambil apa adanya; ilustrasi mempelai dan galeri diekspor dari `ornaments.js`.
- Tema: primary burgundy `#6b0e1b` (juga warna di sekitar kartu), secondary emas `#b88a34`, latar krem `#f7f0e5`, teks `#4a0d15`. Judul Cormorant Garamond, isi DM Sans (Plus Jakarta Sans asli tidak termasuk font bawaan).
- Tata letak Kartu: lengkung emas sebagai bingkai setiap kartu; seperlima atasnya melengkung dan tetap utuh, sisi lurusnya yang dipanjangkan (di 60%). Bukaannya mulai 5% dari tepi, jadi area aman ditentukan bunga sudut (38% lebar kartu, hampir sama tinggi): atas 24%, bawah 23% tinggi bingkai, samping 14%. Sampul, ayat, dan hitung mundur berlatar Primer dengan kisi di belakang dan dua lentera tergantung dari tepi atas di 33% dan 67% (di luar bunga sudut), jadi teksnya mulai lebih rendah (atas 28%).
- Kontras (R-25), diukur per piksel huruf, saat kilau di puncaknya: semua bagian tanpa piksel di bawah 4,5:1 (terburuk di kartu burgundy: hitung mundur 9,2:1). Teks terang pada kartu Primer tetap diberi halo gelap.
- Gerak: pembuka Pintu, kartu ikut miring, animasi Kartu 3D, kelopak dan kilau sekali saat dibuka. Bagian Mempelai bertumpuk dan judul Salam serta teks Ayat satu tingkat lebih kecil, karena kolom di dalam bingkai sempit.
- Ornamen bergerak (R-19, alasan: menyamai template asli, yang semua ornamennya bergerak dan masuk dengan efek): bunga sudut masuk dari atas/bawah bergiliran lalu bergoyang di sudutnya; lentera turun masuk lalu berayun dari rantainya; cahaya di badan lentera berdenyut (gerak "Berdenyut"); sapuan kilau emas lewat di belakang isi setiap kartu (gerak "Kilau menyapu"). Dengan pengurangan gerak semua berhenti dan kilau disembunyikan, karena sapuan yang diam hanya jadi garis terang.
- Yang tidak dibawa dari template asli: kelopak WebGL (diganti canvas ringan), panel "Studio Template", ucapan di localStorage (ucapan kini tersimpan di server), file .ics (diganti "Simpan ke kalender").

### Browser bawaan HP (Chromium lama)

Banyak HP Android membuka tautan WhatsApp di browser bawaan pabrik yang memakai Chromium 9x–10x. Di sana deklarasi dengan `svh`/`dvh`, `color-mix()`, `cqw`, properti `translate`/`rotate`/`scale`, dan aturan `:has()` dibuang seluruhnya. Akibatnya ukuran huruf dasar jadi 16px, ornamen dan foto bebas bergeser dari titik jangkarnya, dan hati kalender lepas dari tanggalnya.

- `postcss-legacy-fallbacks.js` (dipasang di `postcss.config.js`) memberi setiap deklarasi `svh`/`color-mix()` nilai polos (`vh`, warna terdekat). Campuran dengan `transparent` tetap akurat lewat `rgba()` dari kembaran `-rgb` warna tema (`ThemeResolver`, `SectionColors`); variabel warna baru yang dibuat transparan perlu kembaran itu dan didaftarkan di `CHANNEL_VARIABLE`. Nilai aslinya dipindah ke blok `@supports` tepat setelah aturannya, karena minifier menggabungkan dua deklarasi yang berisi `var()`.
- `invitation.css` bagian "Older browsers": penempatan yang sama lewat `transform` (ornamen membaca `--inv-ornament-place` dari `Ornaments::style`). Foto kolase dan polaroid tetap tegak di browser lama karena `transform`-nya dipakai animasi masuk.
- `build.target` di `vite.config.js` (Chrome 84, iOS 14.5) wajib tetap ada. Tanpa itu build menulis `@media (width<=500px)`, yang dibuang browser sebelum Chrome 104 beserta semua aturan ponsel di dalamnya, termasuk ukuran huruf dasar.
- `vite-browser-support.js` menggagalkan build bila CSS atau JavaScript butuh browser yang lebih baru dari `build.target` (data MDN) dan belum punya cadangan. Perbaiki dengan nilai polos sebelumnya atau blok `@supports`; daftar `OPTIONAL` hanya untuk fitur yang halamannya tetap rapi tanpanya. Style inline di Blade dan PHP tidak ikut diperiksa. Build yang gagal tidak menghapus aset lama.
- `:is()`, `:where()`, dan `:not(a, b)` otomatis mendapat salinan tanpa pseudo itu untuk Chromium 84–87.
- CSS template impor HTML tidak lewat build; `OlderBrowserCss` menambahkan cadangan yang sama saat diunggah dan memberi peringatan untuk yang tidak bisa digantikan.
- Kotak yang tingginya hanya dari `aspect-ratio` (pita tanggal, foto mempelai, video) punya penyangga `::before` untuk Chromium sebelum 88 dan Safari 14.
- Aturan yang menentukan tata letak tidak memakai `:has()`. Gantinya: kelas `inv-cover--with-bar`, `inv-cover-host--gradient`, dan `inv-clip-sides`, atribut body `data-inv-has-nav` dan `data-inv-preview-bar`, serta `data-inv-overlay` pada pemegang latar foto.
- Jam acara memakai `App\Support\EventTime`: "09.00 WIB", bukan "(Asia/Jakarta)".

---

## Teks dan bahasa

- Bahasa aplikasi Indonesia. Teks sumber ditulis dalam bahasa Inggris di `__()`, terjemahan di `lang/id.json`.
- Nada: sopan dan hangat untuk tamu undangan, singkat dan jelas untuk dashboard.
- Tanpa tanda pisah panjang (em dash) di teks yang ditulis agent (R-02).
- Tombol menyebut aksinya secara spesifik, misalnya "Buka Undangan", "Kirim RSVP", "Simpan Template", bukan "Mulai Sekarang" atau "Pelajari Lebih Lanjut" (R-15).

## Yang dihindari

Dari `rules.md` section 4 ditambah antislop:

- Tampilan admin Bootstrap generik, tabel kuno, dashboard penuh sesak
- Gradien biru-ungu, neon, glow, orb dekoratif
- Bayangan besar di semua komponen
- Animasi tanpa tujuan, atau animasi yang tetap jalan saat reduced motion
- Testimoni, statistik, atau klaim yang dikarang
