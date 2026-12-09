<?php

namespace Database\Seeders;

use App\Enums\TemplateStatus;
use App\Models\Illustration;
use App\Models\InvitationTemplate;
use App\Models\TemplateCategory;
use App\Services\Template\TemplateSchema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Demo templates. Each is pure configuration: sections, variants, theme, decoration, defaults,
 * and sample content, validated by TemplateSchema. Copy is in Indonesian, the app's default locale.
 */
class InvitationTemplateSeeder extends Seeder
{
    public function run(TemplateSchema $schema): void
    {
        foreach (array_keys($this->templates()) as $sortOrder) {
            $this->install($schema, $sortOrder);
        }
    }

    /**
     * Slugs of the demo templates, in their catalog order.
     *
     * @return array<int, string>
     */
    public function slugs(): array
    {
        return array_column($this->templates(), 'slug');
    }

    /**
     * Create or overwrite one demo template (the templates:install command installs a single one this way).
     */
    public function installSlug(TemplateSchema $schema, string $slug): InvitationTemplate
    {
        $sortOrder = array_search($slug, $this->slugs(), true);

        if ($sortOrder === false) {
            throw new \InvalidArgumentException("Unknown demo template [{$slug}].");
        }

        return $this->install($schema, $sortOrder);
    }

    /**
     * The category slug a demo template belongs to.
     */
    public function categoryOf(string $slug): ?string
    {
        return collect($this->templates())->firstWhere('slug', $slug)['category'] ?? null;
    }

    private function install(TemplateSchema $schema, int $sortOrder): InvitationTemplate
    {
        $template = $this->templates()[$sortOrder];

        // A deleted demo template still holds its slug: bring it back instead of colliding with it.
        $installed = InvitationTemplate::withTrashed()->updateOrCreate(
            ['slug' => $template['slug']],
            [
                ...Arr::only($template, ['name', 'description', 'is_premium']),
                ...$schema->validate($template),
                'template_category_id' => TemplateCategory::query()->where('slug', $template['category'])->value('id'),
                'status' => TemplateStatus::Published,
                'sort_order' => $sortOrder,
            ],
        );

        if ($installed->trashed()) {
            $installed->restore();
        }

        return $installed;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function templates(): array
    {
        $weddingSample = $this->weddingSample();

        return [
            [
                'slug' => 'elegant-wedding',
                'name' => 'Elegant Wedding',
                'category' => 'wedding',
                'description' => 'Tipografi serif yang klasik, sampul berbingkai, dan palet hijau sage yang tenang.',
                'is_premium' => false,
                'theme' => ['preset' => 'elegant'],
                'decoration' => ['divider' => 'flourish', 'texture' => 'paper', 'animation' => 'fade-up'],
                'schema' => ['sections' => [
                    ['type' => 'cover', 'variant' => 'framed'],
                    ['type' => 'quote', 'background' => 'muted'],
                    ['type' => 'couple', 'variant' => 'side-by-side'],
                    ['type' => 'countdown', 'background' => 'primary'],
                    ['type' => 'event', 'variant' => 'cards', 'background' => 'muted'],
                    'story',
                    ['type' => 'gallery', 'variant' => 'grid', 'background' => 'muted'],
                    'maps',
                    ['type' => 'rsvp', 'background' => 'muted'],
                    'gift',
                    ['type' => 'wishes', 'background' => 'muted'],
                    'closing',
                ]],
                'default_configuration' => [
                    'couple' => ['heading' => 'Kedua Mempelai'],
                    'gift' => ['heading' => 'Amplop Digital'],
                ],
                'sample_content' => $weddingSample,
            ],
            [
                'slug' => 'botanical-romance',
                'name' => 'Botanical Romance',
                'category' => 'wedding',
                'description' => 'Nuansa merah muda lembut, judul bergaya tulisan tangan, dan galeri masonry.',
                'is_premium' => true,
                'theme' => ['preset' => 'romantic', 'primary_color' => '#8a5a63'],
                'decoration' => ['divider' => 'flourish', 'texture' => 'linen', 'animation' => 'fade'],
                'schema' => ['sections' => [
                    ['type' => 'cover', 'variant' => 'centered'],
                    ['type' => 'couple', 'variant' => 'stacked'],
                    ['type' => 'event', 'variant' => 'list', 'background' => 'muted'],
                    'countdown',
                    ['type' => 'gallery', 'variant' => 'masonry', 'background' => 'muted'],
                    'dress_code',
                    ['type' => 'rsvp', 'background' => 'primary'],
                    'gift',
                    ['type' => 'contact', 'background' => 'muted'],
                    'closing',
                ]],
                'default_configuration' => [
                    'couple' => ['heading' => 'Dua Hati'],
                    'gift' => ['heading' => 'Amplop Digital'],
                ],
                'sample_content' => [
                    ...$weddingSample,
                    'dress_code' => ['description' => 'Busana formal bernuansa pastel.', 'colors' => ['#e9b8c1', '#f6e7d8', '#c9d6c3']],
                    'contact' => ['contacts' => [['name' => 'Sarah (adik mempelai wanita)', 'role' => 'Koordinator tamu', 'phone' => '081234567890']]],
                ],
            ],
            [
                'slug' => 'golden-engagement',
                'name' => 'Golden Engagement',
                'category' => 'engagement',
                'description' => 'Tampilan gelap dan mewah dengan aksen emas untuk malam lamaran.',
                'is_premium' => true,
                'theme' => ['preset' => 'luxury'],
                'decoration' => ['divider' => 'line', 'texture' => 'grain', 'animation' => 'zoom'],
                'schema' => ['sections' => [
                    ['type' => 'cover', 'variant' => 'centered'],
                    'couple',
                    ['type' => 'event', 'background' => 'muted'],
                    'countdown',
                    ['type' => 'gallery', 'background' => 'muted'],
                    'rsvp',
                    'closing',
                ]],
                'default_configuration' => [
                    'couple' => ['heading' => 'Pasangan'],
                ],
                'sample_content' => [
                    ...$weddingSample,
                    'cover' => ['title' => 'Adam & Hawa', 'subtitle' => 'Malam Lamaran', 'date_text' => 'Sabtu, 12 Juni 2027', 'background_image' => '/images/demo/cover.svg', 'overlay' => true],
                    'event' => ['events' => [['title' => 'Makan Malam Lamaran', 'date' => '2027-06-12', 'start_time' => '19:00', 'end_time' => '22:00', 'venue' => 'The Glasshouse', 'address' => 'Jl. Senopati No. 8, Jakarta']]],
                ],
            ],
            [
                'slug' => 'joyful-birthday',
                'name' => 'Joyful Birthday',
                'category' => 'birthday',
                'description' => 'Cerah, modern, dan ceria — lengkap dengan susunan acara dan dinding ucapan.',
                'is_premium' => false,
                'theme' => ['preset' => 'modern', 'secondary_color' => '#f59e0b'],
                'decoration' => ['divider' => 'dots', 'texture' => 'none', 'animation' => 'fade-up'],
                'schema' => ['sections' => [
                    ['type' => 'cover', 'variant' => 'centered'],
                    'couple',
                    ['type' => 'event', 'background' => 'muted'],
                    ['type' => 'countdown', 'background' => 'primary'],
                    'timeline',
                    ['type' => 'gallery', 'background' => 'muted'],
                    'rsvp',
                    ['type' => 'wishes', 'background' => 'muted'],
                    'closing',
                ]],
                'default_configuration' => [
                    'couple' => ['heading' => 'Yang Berulang Tahun'],
                    'event' => ['heading' => 'Detail Pesta'],
                    'timeline' => ['heading' => 'Susunan Acara'],
                ],
                'sample_content' => [
                    'cover' => ['title' => 'Sarah Ulang Tahun ke-7!', 'subtitle' => 'Pesta Ulang Tahun', 'date_text' => 'Minggu, 14 Maret 2027'],
                    'couple' => ['intro' => 'Ayo rayakan bersama dengan kue, permainan, dan banyak keseruan.', 'people' => [['name' => 'Sarah', 'role' => '7 tahun', 'photo' => '/images/demo/gallery-1.svg']]],
                    'event' => ['events' => [['title' => 'Pesta Ulang Tahun', 'date' => '2027-03-14', 'start_time' => '15:00', 'end_time' => '18:00', 'venue' => 'Playland Kemang', 'address' => 'Jl. Kemang Raya No. 12, Jakarta']]],
                    'timeline' => ['items' => [['time' => '15:00', 'title' => 'Penyambutan & permainan'], ['time' => '16:00', 'title' => 'Pertunjukan sulap'], ['time' => '17:00', 'title' => 'Tiup lilin & potong kue']]],
                    'gallery' => ['images' => ['/images/demo/gallery-1.svg', '/images/demo/gallery-3.svg', '/images/demo/gallery-4.svg']],
                    'closing' => ['message' => 'Sampai jumpa di pesta!', 'signature' => 'Sarah & keluarga'],
                ],
            ],
            [
                'slug' => 'modern-corporate',
                'name' => 'Modern Corporate',
                'category' => 'corporate',
                'description' => 'Bersih dan minimalis untuk peluncuran produk, seminar, dan acara kantor.',
                'is_premium' => false,
                'theme' => ['preset' => 'minimal', 'primary_color' => '#1e3a5f', 'secondary_color' => '#3b82f6'],
                'decoration' => ['divider' => 'line', 'texture' => 'none', 'animation' => 'fade'],
                'schema' => ['sections' => [
                    ['type' => 'cover', 'variant' => 'centered'],
                    ['type' => 'event', 'background' => 'muted'],
                    'couple',
                    ['type' => 'timeline', 'background' => 'muted'],
                    'maps',
                    ['type' => 'rsvp', 'background' => 'primary'],
                    'contact',
                    'closing',
                ]],
                'default_configuration' => [
                    'couple' => ['heading' => 'Pembicara'],
                    'timeline' => ['heading' => 'Agenda'],
                    'closing' => ['heading' => 'Sampai Jumpa'],
                    'cover' => ['button_label' => 'Lihat Detail'],
                ],
                'sample_content' => [
                    'cover' => ['title' => 'Peluncuran Produk 2027', 'subtitle' => 'Acme Indonesia', 'date_text' => 'Kamis, 20 Mei 2027'],
                    'event' => ['events' => [['title' => 'Acara Peluncuran', 'date' => '2027-05-20', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'Jakarta Convention Center', 'address' => 'Jl. Gatot Subroto, Jakarta']]],
                    'couple' => ['people' => [['name' => 'Rina Hartono', 'role' => 'CEO, Acme Indonesia'], ['name' => 'Budi Santoso', 'role' => 'Head of Product']]],
                    'timeline' => ['items' => [['time' => '09:00', 'title' => 'Registrasi'], ['time' => '09:30', 'title' => 'Sambutan utama'], ['time' => '10:30', 'title' => 'Demo produk'], ['time' => '11:30', 'title' => 'Networking']]],
                    'maps' => ['venue' => 'Jakarta Convention Center', 'address' => 'Jl. Gatot Subroto, Jakarta', 'maps_url' => 'https://maps.google.com/?q=Jakarta+Convention+Center', 'latitude' => -6.2146, 'longitude' => 106.8076],
                    'contact' => ['contacts' => [['name' => 'Tim Acara', 'role' => 'Acme Indonesia', 'phone' => '081298765432']]],
                    'closing' => ['message' => 'Kami menantikan kehadiran Anda.', 'signature' => 'Acme Indonesia'],
                ],
            ],
            $this->mochaGlass(),
            $this->botanicalCream(),
            $this->palace(),
            $this->roseGarden(),
            $this->royalBurgundy(),
        ];
    }

    /**
     * Fifth template, from the "Royal Burgundy & Gold" 3D motion design: no design pack of its own, only builder
     * settings and the design's separate components. Cream cards in a gold arch with burgundy flowers in the corners;
     * the cover, the verse and the countdown on burgundy (background "primary") with a lattice and hanging lanterns.
     * Doors opening, cards that turn with the tilt, falling petals.
     *
     * @return array<string, mixed>
     */
    private function royalBurgundy(): array
    {
        // Library images are referenced by ULID; IllustrationSeeder runs first (DatabaseSeeder, templates:install).
        $library = fn (string $file): ?string => Illustration::query()->whereNull('disk')->where('path', 'illustrations/'.$file)->value('ulid');
        $frame = $library('card-royal-arch.webp');
        $divider = $library('ornament-royal-divider.webp');
        $photos = '/images/demo/royal-burgundy/';

        // Built from the template's separate components, each its own layer as in its markup (arch frame, florals,
        // lattice, lanterns, glow, light sweep). The arch is the card frame: its top fifth curves and keeps its shape,
        // its straight sides lengthen. Its opening starts 5% in; the corner flowers (38% of the card, about as tall)
        // set the safe area: 24% of the frame's height above, 23% below, 14% at the sides.
        $ornament = fn (string $file, array $place): array => ['image' => '/illustrations/'.$file, 'enter' => 'fade', 'duration' => 0.9, ...$place];
        $florals = [
            $ornament('ornament-royal-floral-tl.webp', ['x' => 0, 'y' => 0, 'width' => 38, 'anchor' => 'top-left', 'layer' => 'front', 'depth' => 2, 'motion' => 'sway', 'enter' => 'fade-down']),
            $ornament('ornament-royal-floral-tr.webp', ['x' => 100, 'y' => 0, 'width' => 38, 'anchor' => 'top-right', 'layer' => 'front', 'depth' => 2, 'motion' => 'sway', 'enter' => 'fade-down', 'delay' => 0.15]),
            $ornament('ornament-royal-floral-bl.webp', ['x' => 0, 'y' => 100, 'width' => 38, 'anchor' => 'bottom-left', 'layer' => 'front', 'depth' => 2, 'motion' => 'sway', 'enter' => 'fade-up', 'delay' => 0.3]),
            $ornament('ornament-royal-floral-br.webp', ['x' => 100, 'y' => 100, 'width' => 38, 'anchor' => 'bottom-right', 'layer' => 'front', 'depth' => 2, 'motion' => 'sway', 'enter' => 'fade-up', 'delay' => 0.45]),
        ];
        $shimmer = $ornament('ornament-royal-shimmer.webp', ['x' => 50, 'y' => 50, 'width' => 170, 'anchor' => 'center', 'layer' => 'back', 'motion' => 'shimmer', 'enter' => 'none']);
        $cream = [$shimmer, ...$florals];
        // The burgundy cards: the lattice behind everything, two lanterns hanging from the top edge and swinging from
        // their chain, a glow breathing on each lantern's body, the florals over all.
        $lanterns = [
            $ornament('ornament-royal-lattice.webp', ['x' => 50, 'y' => 50, 'width' => 150, 'anchor' => 'center', 'layer' => 'back', 'opacity' => 70, 'enter' => 'none']),
            $shimmer,
            $ornament('ornament-royal-glow.webp', ['x' => 33, 'y' => 10, 'width' => 30, 'anchor' => 'center', 'layer' => 'back', 'motion' => 'glow']),
            $ornament('ornament-royal-glow.webp', ['x' => 67, 'y' => 10, 'width' => 30, 'anchor' => 'center', 'layer' => 'back', 'motion' => 'glow', 'delay' => 0.2]),
            $ornament('ornament-royal-hanging-lantern.webp', ['x' => 33, 'y' => 0, 'width' => 20, 'anchor' => 'top', 'layer' => 'back', 'depth' => 1, 'motion' => 'sway', 'enter' => 'fade-down', 'duration' => 1.2]),
            $ornament('ornament-royal-hanging-lantern.webp', ['x' => 67, 'y' => 0, 'width' => 20, 'anchor' => 'top', 'layer' => 'back', 'depth' => 1, 'motion' => 'sway', 'enter' => 'fade-down', 'duration' => 1.2, 'delay' => 0.2]),
            ...$florals,
        ];
        // Text on the burgundy cards starts below the lanterns.
        $burgundy = ['card_safe_top' => 28];

        return [
            'slug' => 'royal-burgundy',
            'name' => 'Royal Burgundy',
            'category' => 'wedding',
            'description' => 'Kartu-kartu berbingkai lengkung emas dengan bunga burgundy di setiap sudut, dan kartu burgundy berlentera gantung untuk sampul, ayat, dan hitung mundur. Gerbang terbuka seperti pintu, bunga bergoyang, lentera berayun, dan kartu ikut miring mengikuti ponsel.',
            'is_premium' => true,
            'design' => 'classic',
            'decoration' => [
                'section_layout' => 'cards', 'card_frame' => $frame ? 'image' : 'none', 'card_frame_image' => (string) $frame,
                'card_safe_top' => '24', 'card_safe_side' => '14', 'card_safe_bottom' => '23', 'card_frame_band' => '60', 'card_page' => 'primary',
                'animation' => 'card3d', 'animation_speed' => 'normal', 'opening' => 'doors', 'particles' => 'both',
                'depth_motion' => 'tilt', 'depth_strength' => 'normal', 'card_tilt' => 'on',
                'divider' => $divider ? 'image' : 'flourish', 'divider_image' => (string) $divider, 'divider_size' => 'medium',
                'nav_display' => 'show',
            ],
            'theme' => [
                // The background is the cream of the frame, so the accent text is darkened against what it really sits on.
                'primary_color' => '#6b0e1b', 'secondary_color' => '#b88a34', 'background_color' => '#f7f0e5',
                'surface_color' => '#f7efe5', 'text_color' => '#4a0d15',
                'font_heading' => 'Cormorant Garamond', 'font_body' => 'DM Sans',
                'button_style' => 'pill', 'border_radius' => 'large', 'section_spacing' => 'normal',
            ],
            'schema' => ['sections' => [
                ['type' => 'cover', 'variant' => 'centered', 'background' => 'primary', 'ornaments' => $lanterns],
                // The frames leave a narrow column: long names and the verse a size smaller, portraits above the names.
                ['type' => 'greeting', 'heading_size' => 'smaller', 'ornaments' => $cream],
                ['type' => 'couple', 'variant' => 'stacked', 'ornaments' => $cream],
                ['type' => 'quote', 'background' => 'primary', 'text_size' => 'smaller', 'ornaments' => $lanterns],
                ['type' => 'event', 'variant' => 'cards', 'ornaments' => $cream],
                ['type' => 'countdown', 'background' => 'primary', 'ornaments' => $lanterns],
                ['type' => 'maps', 'ornaments' => $cream],
                ['type' => 'gallery', 'variant' => 'collage', 'ornaments' => $cream],
                ['type' => 'story', 'ornaments' => $cream],
                ['type' => 'wishes', 'ornaments' => $cream],
                ['type' => 'gift', 'ornaments' => $cream],
                ['type' => 'rsvp', 'ornaments' => $cream],
                ['type' => 'health_protocol', 'ornaments' => $cream],
                ['type' => 'closing', 'ornaments' => $cream],
            ]],
            'default_configuration' => [
                'cover' => [...$burgundy, 'title_layout' => 'stacked', 'button_label' => 'Buka Undangan'],
                'greeting' => ['opening' => "Assalamu'alaikum Warahmatullahi Wabarakatuh", 'message' => "Dengan memohon rahmat dan ridha Allah Subhanahu wa Ta'ala, kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir pada pernikahan kami."],
                'couple' => ['heading' => 'Mempelai', 'photo_shape' => 'arch'],
                'quote' => $burgundy,
                'event' => ['heading' => 'Waktu & Tempat'],
                'countdown' => [...$burgundy, 'heading' => 'Menuju Hari Bahagia'],
                'maps' => ['heading' => 'Lokasi Acara'],
                'gallery' => ['heading' => 'Galeri'],
                'story' => ['heading' => 'Love Story'],
                'wishes' => ['heading' => 'Doa & Ucapan', 'description' => 'Doa dan ucapan terbaik dari Bapak/Ibu/Saudara/i sangat berarti bagi kami.'],
                'gift' => ['heading' => 'Hadiah Pernikahan', 'description' => 'Doa restu merupakan hadiah terbaik bagi kami. Namun, jika Bapak/Ibu/Saudara/i berkenan memberikan tanda kasih, dapat melalui:'],
                'rsvp' => ['heading' => 'Konfirmasi Kehadiran', 'description' => 'Mohon kesediaannya untuk mengisi konfirmasi kehadiran.'],
                'health_protocol' => ['heading' => 'Protokol Acara', 'items' => [
                    ['icon' => 'respect', 'text' => 'Menjaga adab'],
                    ['icon' => 'attire', 'text' => 'Berpakaian sopan'],
                    ['icon' => 'clean', 'text' => 'Menjaga kebersihan'],
                    ['icon' => 'no_smoking', 'text' => 'Tidak merokok'],
                ]],
                'closing' => ['heading' => 'Terima Kasih', 'message' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.', 'sign_off' => "Wassalamu'alaikum Warahmatullahi Wabarakatuh"],
            ],
            'sample_content' => [
                'cover' => ['title' => 'Aisyah & Rizal', 'subtitle' => 'The Wedding of', 'date_text' => 'Sabtu, 11 Desember 2027'],
                'greeting' => ['names' => 'Aisyah Putri & Rizal Maulana'],
                'couple' => ['people' => [
                    ['name' => 'Aisyah Putri, S.Psi.', 'role' => 'Mempelai Wanita', 'parents' => 'Putri dari Bapak Ahmad Pranoto & Ibu Siti Rahmah', 'photo' => $photos.'bride.webp', 'instagram' => 'https://instagram.com/'],
                    ['name' => 'Rizal Maulana, S.T.', 'role' => 'Mempelai Pria', 'parents' => 'Putra dari Bapak Dedi Santoso & Ibu Nurhayati', 'photo' => $photos.'groom.webp', 'instagram' => 'https://instagram.com/'],
                ]],
                'quote' => [
                    'arabic_text' => 'وَمِنْ آيَاتِهِ أَنْ خَلَقَ لَكُمْ مِنْ أَنْفُسِكُمْ أَزْوَاجًا لِتَسْكُنُوا إِلَيْهَا وَجَعَلَ بَيْنَكُمْ مَوَدَّةً وَرَحْمَةً',
                    'text' => 'Dan di antara tanda-tanda (kebesaran)-Nya ialah Dia menciptakan pasangan-pasangan untukmu dari jenismu sendiri, agar kamu cenderung dan merasa tenteram kepadanya, dan Dia menjadikan di antaramu rasa kasih dan sayang.',
                    'author' => 'QS. Ar-Rum: 21',
                ],
                'event' => ['events' => [
                    ['title' => 'Akad Nikah', 'icon' => 'ring', 'date' => '2027-12-11', 'start_time' => '08:00', 'venue' => 'Masjid Al-Hikmah', 'address' => 'Jl. Melati No. 10, Yogyakarta', 'maps_url' => 'https://maps.google.com/?q=Yogyakarta', 'add_to_calendar' => true],
                    ['title' => 'Resepsi', 'icon' => 'glasses', 'date' => '2027-12-11', 'start_time' => '10:00', 'end_time' => '14:00', 'venue' => 'Graha Pesona', 'address' => 'Jl. Kenanga No. 15, Yogyakarta', 'maps_url' => 'https://maps.google.com/?q=Graha+Pesona+Yogyakarta', 'add_to_calendar' => true],
                ]],
                'maps' => ['venue' => 'Graha Pesona', 'address' => 'Jl. Kenanga No. 15, Yogyakarta', 'maps_url' => 'https://maps.google.com/?q=Graha+Pesona+Yogyakarta', 'latitude' => -7.7956, 'longitude' => 110.3695],
                'gallery' => ['images' => [$photos.'gallery-bouquet.webp', $photos.'gallery-rings.webp', $photos.'gallery-tablepiece.webp', $photos.'gallery-lanterns.webp']],
                'story' => ['entries' => [
                    ['icon' => 'chat', 'title' => 'Awal Bertemu', 'date' => 'Januari 2024', 'description' => 'Kami pertama kali saling mengenal.'],
                    ['icon' => 'heart', 'title' => 'Menjalin Komitmen', 'date' => 'Juni 2024', 'description' => 'Mulai berkomitmen untuk masa depan bersama.'],
                    ['icon' => 'ring', 'title' => 'Lamaran', 'date' => 'Agustus 2025', 'description' => 'Keluarga besar dipertemukan dalam momen lamaran.'],
                    ['icon' => 'home', 'title' => 'Pernikahan', 'date' => 'Desember 2027', 'description' => 'InsyaAllah, kami akan memulai perjalanan baru sebagai suami dan istri.'],
                ]],
                'gift' => ['accounts' => [
                    ['type' => 'bank', 'provider' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Aisyah Putri'],
                    ['type' => 'bank', 'provider' => 'Mandiri', 'account_number' => '0987654321', 'account_name' => 'Rizal Maulana'],
                ]],
                'rsvp' => ['deadline' => '2027-12-01', 'max_guests' => 4],
                'closing' => ['signature' => 'Aisyah & Rizal'],
            ],
        ];
    }

    /**
     * Fourth design pack: a rose greenhouse in layers (greenhouse and rose arch behind, rose bushes and hanging
     * blossoms in front), with depth motion and the envelope opening. The layers are ornaments, like Palace.
     *
     * @return array<string, mixed>
     */
    private function roseGarden(): array
    {
        $layer = fn (string $file, array $place): array => ['image' => '/illustrations/'.$file, 'motion' => 'none', ...$place];
        // The bush image is cut straight on its left edge, so it sits against the screen edge (mirrored on the right).
        // Behind the content: on short phones the bushes reach the card, and the card and its button must stay on top.
        $bushes = [
            $layer('ornament-rose-bush.webp', ['x' => 0, 'y' => 100, 'width' => 52, 'anchor' => 'bottom-left', 'layer' => 'back', 'depth' => 3, 'enter' => 'fade-right', 'duration' => 1.4]),
            $layer('ornament-rose-bush.webp', ['x' => 100, 'y' => 100, 'width' => 52, 'anchor' => 'bottom-right', 'flip' => true, 'layer' => 'back', 'depth' => 3, 'enter' => 'fade-left', 'duration' => 1.4]),
        ];
        $sample = $this->weddingSample();
        $sample['cover'] = ['title' => 'Romeo & Juliet', 'subtitle' => 'The Wedding of', 'date_text' => 'Sabtu, 12 Juni 2027'];

        return [
            'slug' => 'rose-garden',
            'name' => 'Rose Garden',
            'category' => 'wedding',
            'description' => 'Rumah kaca penuh mawar dilihat dari balik lengkung mawar peach, dengan semak mawar dan juntaian bunga di depan. Lapisannya bergeser saat digulir atau ponsel dimiringkan, dan sampul terbuka seperti amplop.',
            'is_premium' => true,
            'design' => 'rose-garden',
            'decoration' => ['animation' => 'fade-up', 'depth_motion' => 'both', 'depth_strength' => 'normal', 'opening' => 'envelope'],
            'theme' => [
                'primary_color' => '#56664a', 'secondary_color' => '#c99a8f', 'background_color' => '#fbf6f1',
                'surface_color' => '#fffdfa', 'text_color' => '#3b3732',
                'font_heading' => 'Cormorant Garamond', 'font_body' => 'Lora',
                'button_style' => 'pill', 'border_radius' => 'large', 'section_spacing' => 'normal',
            ],
            'schema' => ['sections' => [
                ['type' => 'cover', 'variant' => 'framed', 'ornaments' => [
                    // Far to near: the greenhouse (largest, so its shift never shows an edge), the rose arch, the bushes, the blossoms.
                    $layer('ornament-rose-greenhouse.webp', ['x' => 50, 'y' => 50, 'width' => 200, 'anchor' => 'center', 'layer' => 'back', 'depth' => -3, 'enter' => 'fade', 'duration' => 1.2]),
                    $layer('ornament-rose-arch.webp', ['x' => 50, 'y' => 102, 'width' => 150, 'anchor' => 'bottom', 'layer' => 'back', 'depth' => -1, 'enter' => 'fade-up', 'duration' => 1.4]),
                    ...$bushes,
                    $layer('ornament-hanging-blossom.webp', ['x' => 8, 'y' => -4, 'width' => 26, 'anchor' => 'top', 'layer' => 'front', 'depth' => 4, 'enter' => 'fade-down', 'duration' => 1.6]),
                    $layer('ornament-hanging-blossom.webp', ['x' => 92, 'y' => -8, 'width' => 22, 'anchor' => 'top', 'flip' => true, 'layer' => 'front', 'depth' => 4, 'enter' => 'fade-down', 'duration' => 1.6, 'delay' => 0.2]),
                ]],
                'quote',
                ['type' => 'couple', 'variant' => 'side-by-side'],
                ['type' => 'countdown', 'background' => 'primary'],
                ['type' => 'event', 'variant' => 'cards', 'background' => 'muted'],
                ['type' => 'gallery', 'variant' => 'grid'],
                'rsvp',
                'wishes',
                ['type' => 'closing', 'ornaments' => [
                    $layer('ornament-rose-vine-corner.webp', ['x' => 0, 'y' => 0, 'width' => 36, 'anchor' => 'top-left', 'layer' => 'back', 'opacity' => 30, 'depth' => 2, 'enter' => 'fade-down']),
                    $layer('ornament-rose-vine-corner.webp', ['x' => 100, 'y' => 100, 'width' => 36, 'anchor' => 'bottom-right', 'flip' => true, 'flip_y' => true, 'layer' => 'back', 'opacity' => 30, 'depth' => 2, 'enter' => 'fade-up']),
                ]],
            ]],
            'default_configuration' => [
                'cover' => ['frame_shape' => 'arch', 'frame_style' => 'blur', 'button_label' => 'Buka Undangan'],
                'couple' => ['heading' => 'Kedua Mempelai'],
                'countdown' => ['heading' => 'Menuju Hari Bahagia'],
                'event' => ['heading' => 'Waktu & Tempat'],
                'gallery' => ['heading' => 'Galeri'],
                'rsvp' => ['heading' => 'Konfirmasi Kehadiran'],
                'wishes' => ['heading' => 'Ucapan & Doa'],
                'closing' => ['heading' => 'Terima Kasih', 'message' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.'],
            ],
            'sample_content' => $sample,
        ];
    }

    /**
     * Third design pack: a palace at dusk in layers (backdrop and gate behind, pillars and curtain in front), made
     * to show depth motion and the door opening. The layers are ornaments, so the builder can move every one.
     *
     * @return array<string, mixed>
     */
    private function palace(): array
    {
        $layer = fn (string $file, array $place): array => ['image' => '/illustrations/'.$file, 'motion' => 'none', ...$place];
        // In front on the cover, where they stand beside the arch card; behind the text and faded on the closing,
        // whose text runs the full width.
        $pillars = fn (string $where, int $opacity): array => [
            $layer('ornament-ionic-column.webp', ['x' => -8, 'y' => 100, 'width' => 22, 'anchor' => 'bottom-left', 'layer' => $where, 'opacity' => $opacity, 'depth' => 2, 'enter' => 'fade-right', 'duration' => 1.4]),
            $layer('ornament-ionic-column.webp', ['x' => 108, 'y' => 100, 'width' => 22, 'anchor' => 'bottom-right', 'flip' => true, 'layer' => $where, 'opacity' => $opacity, 'depth' => 2, 'enter' => 'fade-left', 'duration' => 1.4]),
        ];
        $sample = $this->weddingSample();
        $sample['cover'] = ['title' => 'Romeo & Juliet', 'subtitle' => 'The Wedding of', 'date_text' => 'Sabtu, 12 Juni 2027'];

        return [
            'slug' => 'palace',
            'name' => 'Palace',
            'category' => 'wedding',
            'description' => 'Istana senja dilihat dari balik gerbang marmer, dengan pilar dan tirai di depan. Lapisannya bergeser saat digulir atau ponsel dimiringkan, dan sampul terbuka seperti pintu.',
            'is_premium' => true,
            'design' => 'palace',
            'decoration' => ['animation' => 'fade-up', 'depth_motion' => 'both', 'depth_strength' => 'normal', 'opening' => 'doors'],
            'theme' => [
                'primary_color' => '#3d2f52', 'secondary_color' => '#b58e4c', 'background_color' => '#f7f1e6',
                'surface_color' => '#fffaf2', 'text_color' => '#2f2639',
                'font_heading' => 'Cinzel', 'font_body' => 'Lora',
                'button_style' => 'solid', 'border_radius' => 'small', 'section_spacing' => 'normal',
            ],
            'schema' => ['sections' => [
                ['type' => 'cover', 'variant' => 'framed', 'ornaments' => [
                    // Far to near: the palace (largest, so its shift never shows an edge), the gate, the pillars, the curtain.
                    $layer('ornament-palace-dusk.webp', ['x' => 50, 'y' => 50, 'width' => 200, 'anchor' => 'center', 'layer' => 'back', 'depth' => -3, 'enter' => 'fade', 'duration' => 1.2]),
                    // Wide enough that its arch frames the card; its own pillars run off the sides.
                    $layer('ornament-palace-gate.webp', ['x' => 50, 'y' => 102, 'width' => 200, 'anchor' => 'bottom', 'layer' => 'back', 'depth' => -1, 'enter' => 'fade-up', 'duration' => 1.4]),
                    ...$pillars('front', 100),
                    // Raised so only the swags show above the card.
                    $layer('ornament-cream-curtain.webp', ['x' => 50, 'y' => -30, 'width' => 125, 'anchor' => 'top', 'layer' => 'front', 'depth' => 4, 'enter' => 'fade-down', 'duration' => 1.6]),
                ]],
                'quote',
                ['type' => 'couple', 'variant' => 'side-by-side'],
                ['type' => 'countdown', 'background' => 'primary'],
                ['type' => 'event', 'variant' => 'cards', 'background' => 'muted'],
                ['type' => 'gallery', 'variant' => 'grid'],
                'rsvp',
                'wishes',
                ['type' => 'closing', 'ornaments' => [
                    $layer('ornament-palace-gate.webp', ['x' => 50, 'y' => 102, 'width' => 110, 'anchor' => 'bottom', 'layer' => 'back', 'depth' => -1, 'opacity' => 35, 'enter' => 'fade-up']),
                    ...$pillars('back', 40),
                ]],
            ]],
            'default_configuration' => [
                'cover' => ['frame_shape' => 'arch', 'frame_style' => 'blur', 'button_label' => 'Buka Undangan'],
                'couple' => ['heading' => 'Kedua Mempelai'],
                'countdown' => ['heading' => 'Menuju Hari Bahagia'],
                'event' => ['heading' => 'Waktu & Tempat'],
                'gallery' => ['heading' => 'Galeri'],
                'rsvp' => ['heading' => 'Konfirmasi Kehadiran'],
                'wishes' => ['heading' => 'Ucapan & Doa'],
                'closing' => ['heading' => 'Terima Kasih', 'message' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.'],
            ],
            'sample_content' => $sample,
        ];
    }

    /**
     * Second design pack, built from the "Ilham & Aisyah" cream botanical mockup.
     *
     * @return array<string, mixed>
     */
    private function botanicalCream(): array
    {
        $corners = [
            ['image' => '/illustrations/ornament-cream-blossom-corner.svg', 'x' => 0, 'y' => 100, 'width' => 38, 'anchor' => 'bottom-left', 'layer' => 'back', 'enter' => 'fade-up', 'motion' => 'sway'],
            ['image' => '/illustrations/ornament-cream-blossom-corner.svg', 'x' => 100, 'y' => 100, 'width' => 38, 'anchor' => 'bottom-right', 'flip' => true, 'layer' => 'back', 'enter' => 'fade-up', 'motion' => 'sway', 'delay' => 0.3],
        ];

        return [
            'slug' => 'botanical-cream',
            'name' => 'Botanical Cream',
            'category' => 'wedding',
            'description' => 'Halaman krem lembut dengan ilustrasi bunga: foto sampul yang memudar, nama bergaya tulisan tangan dengan monogram, kartu acara berikon, linimasa kisah, serta menu bawah berlabel.',
            'is_premium' => true,
            'design' => 'botanical-cream',
            'decoration' => ['animation' => 'fade-up', 'animation_speed' => 'normal'],
            'theme' => [
                'primary_color' => '#6b5444', 'secondary_color' => '#b49a7c', 'background_color' => '#f7f1e8',
                'surface_color' => '#fffdf9', 'text_color' => '#4b3a2f',
                'font_heading' => 'Cormorant Garamond', 'font_body' => 'Lora',
                'button_style' => 'pill', 'border_radius' => 'large', 'section_spacing' => 'normal',
            ],
            'schema' => ['sections' => [
                ['type' => 'cover', 'ornaments' => $corners],
                'quote',
                'countdown',
                ['type' => 'couple', 'variant' => 'stacked', 'ornaments' => $corners],
                ['type' => 'event', 'variant' => 'cards'],
                'maps',
                ['type' => 'story', 'ornaments' => $corners],
                ['type' => 'gallery', 'variant' => 'grid'],
                'rsvp',
                'gift',
                'wishes',
                ['type' => 'closing', 'ornaments' => $corners],
            ]],
            'default_configuration' => [
                'cover' => ['subtitle' => 'The Wedding of', 'button_label' => 'Gulir ke bawah'],
                'countdown' => ['heading' => 'Menuju Hari Bahagia'],
                'couple' => ['heading' => 'Mempelai', 'photo_shape' => 'circle', 'photo_frame' => '/illustrations/frame-round-cream-wreath.svg', 'photo_frame_inset' => 12],
                'event' => ['heading' => 'Acara Pernikahan'],
                'maps' => ['heading' => 'Lokasi'],
                'story' => ['heading' => 'Kisah Cinta'],
                'gallery' => ['heading' => 'Galeri Foto'],
                'rsvp' => ['heading' => 'Konfirmasi Kehadiran', 'description' => ''],
                'gift' => ['heading' => 'Amplop Digital', 'description' => ''],
                'wishes' => ['heading' => 'Ucapan & Doa', 'description' => 'Tulis ucapan dan doa terbaik untuk kami…'],
                'closing' => ['heading' => 'Terima Kasih', 'message' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.', 'sign_off' => 'Hormat kami,'],
            ],
            'sample_content' => [
                'cover' => ['title' => 'Ilham & Aisyah', 'date_text' => 'Sabtu, 12 Desember 2026', 'background_image' => '/images/demo/cover.svg'],
                'quote' => [
                    'text' => 'Dan di antara tanda-tanda (kebesaran)-Nya ialah Dia menciptakan pasangan-pasangan untukmu dari jenismu sendiri, agar kamu cenderung dan merasa tenteram kepadanya, dan Dia menjadikan di antaramu rasa kasih dan sayang.',
                    'author' => 'QS. Ar-Rum: 21',
                ],
                'couple' => ['people' => [
                    ['name' => 'Ilham Pambudi Utomo', 'parents' => 'Putra pertama dari Bapak Lorem Ipsum & Ibu Dolor Sit Amet', 'photo' => '/illustrations/person-groom-suit.svg', 'instagram' => 'https://instagram.com/'],
                    ['name' => 'Aisyah Nur Rahma', 'parents' => 'Putri pertama dari Bapak Lorem Ipsum & Ibu Dolor Sit Amet', 'photo' => '/illustrations/person-bride-hijab.svg', 'instagram' => 'https://instagram.com/'],
                ]],
                'event' => ['events' => [
                    ['title' => 'Akad Nikah', 'date' => '2026-12-12', 'start_time' => '08:00', 'end_time' => '10:00', 'venue' => 'Masjid Agung Prambanan', 'address' => 'Sleman, Yogyakarta'],
                    ['title' => 'Resepsi', 'date' => '2026-12-12', 'start_time' => '11:00', 'end_time' => '14:00', 'venue' => 'Pendopo Prambanan', 'address' => 'Sleman, Yogyakarta', 'maps_url' => 'https://maps.google.com/?q=Candi+Prambanan', 'add_to_calendar' => true],
                ]],
                'maps' => [
                    'venue' => 'Pendopo Prambanan', 'address' => 'Jl. Raya Solo - Yogyakarta, Bokoharjo, Prambanan, Sleman, Yogyakarta',
                    'maps_url' => 'https://maps.google.com/?q=Candi+Prambanan', 'latitude' => -7.752, 'longitude' => 110.4915,
                ],
                'story' => [
                    'entries' => [
                        ['icon' => 'heart', 'title' => 'Pertemuan', 'date' => '2020', 'description' => 'Berawal dari pertemuan yang tak disengaja, namun memberikan kesan mendalam.'],
                        ['icon' => 'chat', 'title' => 'Pendekatan', 'date' => '2021', 'description' => 'Kami mulai saling mengenal dan menemukan banyak kesamaan.'],
                        ['icon' => 'ring', 'title' => 'Lamaran', 'date' => '2025', 'description' => 'Dengan penuh keyakinan, kami melangkah lebih serius dalam ikatan pertunangan.'],
                        ['icon' => 'home', 'title' => 'Menuju Halal', 'date' => '2026', 'description' => 'InsyaAllah, kami akan menempuh ibadah terpanjang bersama dalam ikatan suci pernikahan.'],
                    ],
                    'closing_quote' => 'Perjalanan ini bukan tentang siapa yang datang lebih dulu, tapi tentang siapa yang tetap tinggal hingga akhirnya kita sampai di titik ini.',
                ],
                'gallery' => ['images' => ['/images/demo/gallery-1.svg', '/images/demo/gallery-2.svg', '/images/demo/gallery-3.svg', '/images/demo/gallery-4.svg', '/illustrations/gallery-bouquet.svg', '/illustrations/gallery-doves.svg', '/illustrations/gallery-cake.svg']],
                'gift' => ['accounts' => [
                    ['type' => 'bank', 'provider' => 'Bank BCA', 'account_number' => '1234567890', 'account_name' => 'Ilham Pambudi Utomo'],
                ]],
                'closing' => ['signature' => 'Ilham & Aisyah', 'photo' => '/images/demo/gallery-4.svg'],
            ],
        ];
    }

    /**
     * First design-pack template, converted from the "Arina & Bagas" HTML design.
     *
     * @return array<string, mixed>
     */
    private function mochaGlass(): array
    {
        return [
            'slug' => 'mocha-glass',
            'name' => 'Mocha Glass',
            'category' => 'wedding',
            'description' => 'Sampul foto layar penuh yang terbuka ke atas, kartu kaca buram, kilau partikel, dan menu bawah. Di desktop tampil panel foto di samping undangan.',
            'is_premium' => true,
            'design' => 'mocha-glass',
            'decoration' => ['animation' => 'fade-up', 'animation_speed' => 'normal'],
            'theme' => [
                'primary_color' => '#0f0b08', 'secondary_color' => '#d8c3a0', 'background_color' => '#2e221a',
                'surface_color' => '#f7f2e9', 'text_color' => '#ffffff',
                'font_heading' => 'Cinzel Decorative', 'font_body' => 'Jost',
                'button_style' => 'pill', 'border_radius' => 'large', 'section_spacing' => 'normal',
            ],
            'schema' => ['sections' => [
                'cover', 'quote', ['type' => 'couple', 'variant' => 'stacked'], ['type' => 'event', 'variant' => 'list'], 'story',
                ['type' => 'gallery', 'variant' => 'slideshow'], 'rsvp', 'gift', 'wishes', 'dress_code', 'health_protocol', 'closing',
            ]],
            'default_configuration' => [
                'cover' => ['subtitle' => 'The Wedding of', 'button_label' => 'Buka Undangan'],
                'couple' => ['heading' => '', 'opening' => 'بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ', 'intro' => "Kami mohon do'a & restunya atas pernikahan kami"],
                'event' => ['heading' => 'Acara'],
                'story' => ['heading' => 'Kisah Cinta'],
                'rsvp' => ['heading' => 'RSVP', 'description' => ''],
                'gift' => ['heading' => 'Kado', 'description' => '', 'wishlist_heading' => 'Daftar Kado'],
                'wishes' => ['heading' => 'Ucapan & Doa', 'description' => ''],
                'closing' => ['heading' => 'Hormat Kami', 'message' => "Atas kehadiran saudara/(i) & do'a restunya, kami ucapkan terima kasih"],
            ],
            'sample_content' => [
                'cover' => ['title' => 'Arina & Bagas', 'date_text' => 'Kamis, 31 Desember 2026', 'background_image' => '/images/demo/cover.svg'],
                'quote' => [
                    'arabic_text' => 'وَمِنْ اٰيٰتِهٖٓ اَنْ خَلَقَ لَكُمْ مِّنْ اَنْفُسِكُمْ اَزْوَاجًا لِّتَسْكُنُوْٓا اِلَيْهَا وَجَعَلَ بَيْنَكُمْ مَّوَدَّةً وَّرَحْمَةً',
                    'text' => 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu isteri-isteri dari jenismu sendiri, supaya kamu merasa tenang dan tentram kepadanya, dan dijadikan-Nya diantaramu rasa kasih dan sayang.',
                    'author' => 'QS. Ar-Rum: 21',
                ],
                'couple' => ['people' => [
                    ['name' => 'Arina Febriana', 'parents' => 'Putri ke-1 Bpk. Sumarni & Ibu Maryati', 'photo' => '/illustrations/person-bride-hijab.svg', 'instagram' => 'https://instagram.com/', 'facebook' => 'https://facebook.com/'],
                    ['name' => 'Bagas Sadewa', 'parents' => 'Putra ke-2 Bpk. Samuel & Ibu Masuya', 'photo' => '/illustrations/person-groom-peci.svg', 'instagram' => 'https://instagram.com/', 'tiktok' => 'https://tiktok.com/'],
                ]],
                'event' => ['events' => [
                    ['title' => 'Akad Nikah', 'date' => '2026-12-31', 'start_time' => '08:00', 'end_time' => '10:00', 'notice' => 'Acara ini diselenggarakan secara terbatas dan hanya diperuntukan bagi keluarga serta tamu undangan tertentu.'],
                    ['title' => 'Resepsi', 'date' => '2026-12-31', 'start_time' => '10:00', 'end_time' => '14:00', 'venue' => 'Grand Ballroom Hotel', 'address' => 'Jl. Contoh No. 123, Kota Bandung, Jawa Barat', 'maps_url' => 'https://maps.google.com/?q=Bandung', 'add_to_calendar' => true],
                ]],
                'story' => ['entries' => [
                    ['title' => 'Pertemuan Pertama', 'description' => 'Kisah ini berawal ketika jumpa pandangan pertama di kampus.', 'image' => '/illustrations/story-coffee.svg'],
                    ['title' => 'Lamaran', 'description' => 'Tak disangka, cerita ini semakin erat untuk memperkokoh niat beribadah. Sehingga prosesi lamaran ini dilaksanakan.', 'image' => '/illustrations/story-rings.svg'],
                ]],
                'gallery' => ['images' => ['/images/demo/gallery-1.svg', '/images/demo/gallery-2.svg', '/images/demo/gallery-3.svg', '/images/demo/gallery-4.svg']],
                'gift' => [
                    'accounts' => [
                        ['type' => 'bank', 'provider' => 'Bank BCA', 'account_number' => '1234567890', 'account_name' => 'Arina Febriana'],
                        ['type' => 'bank', 'provider' => 'Bank Mandiri', 'account_number' => '0987654321', 'account_name' => 'Bagas Sadewa'],
                    ],
                    'wishlist' => [
                        ['item' => 'Rice Cooker', 'url' => 'https://www.tokopedia.com/'],
                        ['item' => 'Set Peralatan Makan', 'url' => 'https://www.tokopedia.com/'],
                        ['item' => 'Sprei King Size', 'url' => 'https://www.tokopedia.com/'],
                    ],
                ],
                'dress_code' => [
                    'heading' => 'Dresscode',
                    'description' => 'Kami senang bila tamu berbusana sesuai momen istimewa kami.',
                    'men' => 'Semi formal / formal',
                    'women' => 'Semi formal / formal',
                    'color_note' => 'Earth tone, pastel, atau netral',
                    'avoid' => 'Jeans, kaos, celana pendek & sandal jepit',
                    'notes' => "Area parkir luas tersedia\nPetugas parkir siap membantu\nMohon parkir di area yang disediakan",
                ],
                'closing' => ['signature' => 'Arina & Bagas', 'inviters' => 'Kel. Bpk Sumarni & Ibu Sukmana'],
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function weddingSample(): array
    {
        return [
            'cover' => ['title' => 'Romeo & Juliet', 'subtitle' => 'Pernikahan', 'date_text' => 'Sabtu, 12 Juni 2027', 'background_image' => '/images/demo/cover.svg', 'overlay' => true],
            'quote' => ['text' => 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri, supaya kamu merasa tenteram kepadanya.', 'author' => 'QS. Ar-Rum: 21'],
            'couple' => [
                'intro' => 'Dengan memohon rahmat dan rida Tuhan Yang Maha Esa, kami bermaksud menyelenggarakan pernikahan kami.',
                'people' => [
                    ['name' => 'Romeo Pratama', 'role' => 'Mempelai Pria', 'parents' => 'Putra dari Bapak & Ibu Pratama', 'photo' => '/images/demo/gallery-2.svg'],
                    ['name' => 'Juliet Lestari', 'role' => 'Mempelai Wanita', 'parents' => 'Putri dari Bapak & Ibu Lestari', 'photo' => '/images/demo/gallery-3.svg'],
                ],
            ],
            'event' => ['events' => [
                ['title' => 'Akad Nikah', 'date' => '2027-06-12', 'start_time' => '10:00', 'end_time' => '11:30', 'venue' => 'Masjid Agung Al-Azhar', 'address' => 'Jl. Sisingamangaraja, Jakarta'],
                ['title' => 'Resepsi', 'date' => '2027-06-12', 'start_time' => '19:00', 'end_time' => '21:30', 'venue' => 'Jakarta Convention Center', 'address' => 'Jl. Gatot Subroto, Jakarta'],
            ]],
            'story' => ['entries' => [
                ['date' => '2019', 'title' => 'Pertama Bertemu', 'description' => 'Kami bertemu di acara ulang tahun seorang teman.'],
                ['date' => '2022', 'title' => 'Lamaran', 'description' => 'Lamaran sederhana saat matahari terbenam di tepi pantai.'],
                ['date' => '2027', 'title' => 'Pernikahan', 'description' => 'Dan kini, selamanya dimulai.'],
            ]],
            'gallery' => ['images' => ['/images/demo/gallery-1.svg', '/images/demo/gallery-2.svg', '/images/demo/gallery-3.svg', '/images/demo/gallery-4.svg']],
            'maps' => ['venue' => 'Jakarta Convention Center', 'address' => 'Jl. Gatot Subroto, Jakarta', 'maps_url' => 'https://maps.google.com/?q=Jakarta+Convention+Center', 'latitude' => -6.2146, 'longitude' => 106.8076],
            'rsvp' => ['deadline' => '2027-05-30'],
            'gift' => ['accounts' => [['type' => 'bank', 'provider' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Romeo Pratama']]],
            'closing' => ['message' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.', 'signature' => 'Romeo & Juliet'],
        ];
    }
}
