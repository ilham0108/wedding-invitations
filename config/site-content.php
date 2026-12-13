<?php

/*
|--------------------------------------------------------------------------
| Marketing site content (Admin CMS, rules.md section 52)
|--------------------------------------------------------------------------
|
| Each section is edited at /admin/content and stored in site_contents
| (one row per section). "defaults" is what the site shows until the admin
| saves the section. Content is written in one language (Indonesian), so it
| is not translated. Templates and pricing amounts stay database-driven.
|
| Headlines accept *asterisks* around a word to highlight it.
| "image" keys are optional uploaded photos; without one, the page draws an
| illustrated fallback.
|
*/

return [

    // Font Awesome icons offered for hero highlights, steps and features (validated against this list).
    'icons' => [
        'fa-regular fa-pen-to-square', 'fa-solid fa-mobile-screen', 'fa-regular fa-heart', 'fa-solid fa-leaf',
        'fa-solid fa-table-cells-large', 'fa-solid fa-pencil', 'fa-regular fa-eye', 'fa-solid fa-share-nodes',
        'fa-solid fa-camera', 'fa-regular fa-map', 'fa-regular fa-calendar-days', 'fa-regular fa-comment',
        'fa-solid fa-user-group', 'fa-solid fa-music', 'fa-brands fa-whatsapp', 'fa-regular fa-envelope-open',
        'fa-brands fa-instagram', 'fa-solid fa-gift', 'fa-regular fa-images', 'fa-regular fa-clock',
        'fa-regular fa-circle-check', 'fa-solid fa-location-dot', 'fa-solid fa-swatchbook', 'fa-solid fa-palette',
        'fa-solid fa-wand-magic-sparkles', 'fa-solid fa-user-plus', 'fa-solid fa-qrcode', 'fa-regular fa-gem',
        'fa-solid fa-shield-halved', 'fa-solid fa-bolt', 'fa-regular fa-comment-dots', 'fa-solid fa-paper-plane',
        'fa-regular fa-star', 'fa-solid fa-crown', 'fa-solid fa-headset', 'fa-solid fa-link',
    ],

    'sections' => [
        'hero' => [
            'label' => 'Hero',
            'defaults' => [
                // Handwritten line above the headline.
                'badge' => 'untuk hari bahagia kalian berdua',
                // The page's <h1>: keep "undangan pernikahan digital" in it (search keyword).
                'title' => 'Kabar bahagia kalian, dalam satu undangan pernikahan *digital*',
                'subtitle' => 'Pilih template, isi data acara, lalu kirim ke tiap tamu lewat WhatsApp. Konfirmasi hadir dan ucapan mereka masuk ke satu dasbor.',
                // Search result title and description; empty = the headline and the text under it.
                'seo_title' => 'Undangan Pernikahan Digital, Kirim via WhatsApp',
                'seo_description' => 'Buat undangan pernikahan digital dengan nama tiap tamu, kirim lewat WhatsApp, dan terima RSVP serta ucapan di satu dasbor. Gratis untuk 50 tamu.',
                'secondary_label' => 'Coba demo undangan',
                'primary_label' => 'Buat undangan gratis',
                // Link-preview picture (og:image); the hero shows the bundled phone picture.
                'image' => null,
                'items' => [
                    ['icon' => 'fa-solid fa-mobile-screen', 'title' => 'Dibuka di browser, tanpa aplikasi'],
                    ['icon' => 'fa-brands fa-whatsapp', 'title' => 'Kirim lewat WhatsApp'],
                    ['icon' => 'fa-regular fa-circle-check', 'title' => 'RSVP masuk ke dasbor'],
                ],
            ],
        ],
        // Live demo: a real published template in a phone frame; each item jumps the frame to one
        // section type (config invitation.sections), so guests' view is shown, not described.
        'demo' => [
            'label' => 'Live demo',
            'defaults' => [
                'eyebrow' => 'coba sendiri, yuk',
                'heading' => 'Contoh undangan digital yang bisa Anda *buka* sekarang',
                'subtitle' => 'Ini template sungguhan. Pilih satu bagian, dan layar ponsel pindah ke bagian itu, persis seperti yang dilihat tamu Anda.',
                // Slug of the template shown first; empty = the first published template.
                'template' => '',
                'items' => [
                    ['icon' => 'fa-regular fa-envelope-open', 'section' => 'cover', 'title' => 'Sampul dengan nama tamu', 'description' => 'Setiap tamu membuka tautan yang menyapa namanya sendiri.'],
                    ['icon' => 'fa-regular fa-calendar-days', 'section' => 'event', 'title' => 'Waktu dan tempat acara', 'description' => 'Akad, resepsi, atau acara lain lengkap dengan jamnya.'],
                    ['icon' => 'fa-regular fa-map', 'section' => 'maps', 'title' => 'Peta lokasi', 'description' => 'Tamu langsung membuka petunjuk arah dari undangan.'],
                    ['icon' => 'fa-regular fa-circle-check', 'section' => 'rsvp', 'title' => 'Konfirmasi kehadiran', 'description' => 'Jawaban tamu masuk ke dasbor Anda beserta jumlah orangnya.'],
                    ['icon' => 'fa-regular fa-comment', 'section' => 'wishes', 'title' => 'Ucapan dan doa', 'description' => 'Tampil langsung, atau setelah Anda setujui dari dasbor.'],
                    ['icon' => 'fa-solid fa-gift', 'section' => 'gift', 'title' => 'Amplop digital', 'description' => 'Nomor rekening atau dompet digital yang bisa disalin tamu.'],
                ],
            ],
        ],
        'templates' => [
            'label' => 'Templates',
            'defaults' => [
                'eyebrow' => 'pilih yang paling "kalian banget"',
                'heading' => 'Template undangan pernikahan, ulang tahun, dan acara *kantor*',
                'subtitle' => 'Setiap template bisa dibuka penuh sebelum Anda mendaftar. Warna, foto, dan musiknya Anda ganti sendiri.',
                'link_label' => 'Lihat semua template',
            ],
        ],
        'steps' => [
            'label' => 'How it works',
            'defaults' => [
                'eyebrow' => 'dari daftar tamu sampai terkirim',
                'heading' => 'Cara membuat undangan digital dalam *empat* langkah',
                // Shown as a handwritten note under the steps.
                'subtitle' => 'undangan baru terlihat tamu setelah Anda terbitkan',
                'items' => [
                    ['icon' => 'fa-solid fa-swatchbook', 'title' => 'Pilih template', 'description' => 'Untuk akad dan resepsi, lamaran, ulang tahun, atau acara kantor.'],
                    ['icon' => 'fa-solid fa-pencil', 'title' => 'Isi data acara', 'description' => 'Nama mempelai, jadwal, lokasi peta, galeri foto, dan musik latar.'],
                    ['icon' => 'fa-solid fa-user-plus', 'title' => 'Masukkan daftar tamu', 'description' => 'Tambah satu per satu atau impor sekaligus. Tiap tamu dapat tautan sendiri.'],
                    ['icon' => 'fa-brands fa-whatsapp', 'title' => 'Kirim lewat WhatsApp', 'description' => 'Kirim dari dasbor, lalu lihat siapa saja yang sudah konfirmasi hadir.'],
                ],
            ],
        ],
        'features' => [
            'label' => 'Features',
            'defaults' => [
                'eyebrow' => 'lebih dari kartu undangan',
                'heading' => 'Fitur untuk sebelum, saat, dan sesudah *acara*',
                'subtitle' => '',
                // "moment" groups the list on the home page (keys of "moments" below).
                'items' => [
                    ['icon' => 'fa-regular fa-envelope-open', 'moment' => 'before', 'title' => 'Undangan personal', 'description' => 'Sampul menyapa nama tiap tamu.'],
                    ['icon' => 'fa-brands fa-whatsapp', 'moment' => 'before', 'title' => 'Kirim via WhatsApp', 'description' => 'Pesan personal ke banyak tamu sekaligus.'],
                    ['icon' => 'fa-regular fa-clock', 'moment' => 'before', 'title' => 'Hitung mundur', 'description' => 'Sisa hari menuju acara di halaman undangan.'],
                    ['icon' => 'fa-regular fa-map', 'moment' => 'day', 'title' => 'Peta dan petunjuk arah', 'description' => 'Tamu membuka Google Maps dari undangan.'],
                    ['icon' => 'fa-regular fa-images', 'moment' => 'day', 'title' => 'Galeri foto dan video', 'description' => 'Ada tata letak kolase seperti foto cetak.'],
                    ['icon' => 'fa-solid fa-music', 'moment' => 'day', 'title' => 'Musik latar', 'description' => 'Dari pustaka, atau unggah lagu sendiri di paket Premium.'],
                    ['icon' => 'fa-regular fa-circle-check', 'moment' => 'after', 'title' => 'Konfirmasi kehadiran', 'description' => 'Jawaban dan jumlah orang masuk ke dasbor.'],
                    ['icon' => 'fa-regular fa-comment', 'moment' => 'after', 'title' => 'Ucapan dan doa', 'description' => 'Tampil langsung, atau setelah Anda setujui.'],
                    ['icon' => 'fa-solid fa-gift', 'moment' => 'after', 'title' => 'Amplop digital', 'description' => 'Nomor rekening atau dompet digital yang bisa disalin.'],
                    ['icon' => 'fa-brands fa-instagram', 'moment' => 'after', 'title' => 'Gambar Instagram Story', 'description' => 'Diunduh, siap dibagikan.'],
                ],
            ],
        ],
        'pricing' => [
            'label' => 'Pricing',
            'defaults' => [
                'eyebrow' => 'tenang, mulainya gratis',
                'heading' => 'Harga undangan digital, mulai *gratis*',
                'subtitle' => 'Naik paket saat acara Anda butuh lebih banyak tamu, pesan WhatsApp, atau desain premium.',
            ],
        ],
        'faq' => [
            'label' => 'FAQ',
            'defaults' => [
                'eyebrow' => 'yang sering ditanyakan',
                'heading' => 'Pertanyaan tentang undangan *digital*',
                // Facts from config/plans.php and the plans table; update them when the plans change.
                'items' => [
                    ['question' => 'Apakah tamu perlu memasang aplikasi untuk membuka undangan?', 'answer' => 'Tidak. Undangan dibuka di browser ponsel dari tautan yang Anda kirim lewat WhatsApp.'],
                    ['question' => 'Berapa tamu yang bisa diundang dengan paket gratis?', 'answer' => '50 tamu untuk satu undangan. Paket Basic menaikkannya menjadi 300 tamu, Premium 1.000 tamu.'],
                    ['question' => 'Bisakah setiap tamu disapa dengan namanya?', 'answer' => 'Bisa. Setiap tamu di daftar tamu mendapat tautan sendiri, dan sampul undangan menampilkan namanya.'],
                    ['question' => 'Berapa lama undangan berbayar aktif?', 'answer' => 'Paket Basic dan Premium berlaku 365 hari. Paket Business ditagih per bulan atau per tahun.'],
                    ['question' => 'Bagaimana konfirmasi hadir dan ucapan tamu sampai ke saya?', 'answer' => 'Keduanya masuk ke dasbor. Ucapan bisa tampil langsung di undangan atau menunggu persetujuan Anda.'],
                    ['question' => 'Bisakah logo Invitefully dihapus dari undangan?', 'answer' => 'Bisa, mulai dari paket Basic.'],
                ],
            ],
        ],
        'cta' => [
            'label' => 'Call to action',
            'defaults' => [
                'eyebrow' => 'dengan cinta,',
                'heading' => 'Siapkan undangan pertama Anda, *gratis* untuk 50 tamu',
                'text' => 'Tanpa kartu kredit. Naik paket hanya saat daftar tamu Anda bertambah.',
                'button_label' => 'Buat undangan gratis',
                // Wide photo behind the envelope.
                'image' => null,
            ],
        ],
        'contact' => [
            'label' => 'Footer & contact',
            'defaults' => [
                'tagline' => 'Undangan digital untuk pernikahan, lamaran, ulang tahun, dan acara keluarga di Indonesia.',
                'email' => '',
                'whatsapp' => '',
                'address' => '',
                'instagram' => '',
                'facebook' => '',
                'tiktok' => '',
                'youtube' => '',
            ],
        ],
    ],

    // Groups of the features list on the home page (labels are translated).
    'moments' => [
        'before' => 'Before the big day',
        'day' => 'On the day',
        'after' => 'From your guests to you',
    ],

    // Lists are capped so the page stays readable.
    'max_items' => ['hero' => 6, 'demo' => 8, 'steps' => 6, 'features' => 24, 'faq' => 30],

];
