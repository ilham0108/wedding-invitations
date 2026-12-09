<?php

namespace Database\Seeders;

use App\Enums\IllustrationCategory;
use App\Models\Illustration;
use Illuminate\Database\Seeder;

/**
 * Built-in starter illustrations shipped in public/illustrations: hand-written SVG, and WebP layers cut from
 * Freepik stock for the Palace and Rose Garden designs (free license: credited on the page, see config
 * "designs.*.credits").
 * Idempotent: existing rows are left as the admin configured them.
 */
class IllustrationSeeder extends Seeder
{
    private const ILLUSTRATIONS = [
        ['cover', 'cover-floral-arch.svg', 'Lengkung Bunga', 1200, 1600],
        ['cover', 'cover-botanical.svg', 'Daun Botani', 1200, 1600],
        ['cover', 'cover-sunset-hills.svg', 'Bukit Senja', 1200, 1600],
        ['person', 'person-groom-peci.svg', 'Mempelai Pria (Peci)', 600, 600],
        ['person', 'person-groom-suit.svg', 'Mempelai Pria (Jas)', 600, 600],
        ['person', 'person-bride.svg', 'Mempelai Wanita', 600, 600],
        ['person', 'person-bride-hijab.svg', 'Mempelai Wanita (Hijab)', 600, 600],
        ['person', 'person-child.svg', 'Anak', 600, 600],
        ['story', 'story-rings.svg', 'Cincin', 600, 600],
        ['story', 'story-plane.svg', 'Perjalanan', 600, 600],
        ['story', 'story-coffee.svg', 'Kencan Kopi', 600, 600],
        ['story', 'story-home.svg', 'Rumah Kita', 600, 600],
        ['gallery', 'gallery-bouquet.svg', 'Buket Bunga', 600, 600],
        ['gallery', 'gallery-doves.svg', 'Sepasang Merpati', 600, 600],
        ['gallery', 'gallery-cake.svg', 'Kue Pengantin', 600, 600],
        ['ornament', 'ornament-flower-corner.svg', 'Rangkaian Bunga (pojok)', 400, 400],
        ['ornament', 'ornament-hanging-branch.svg', 'Ranting Menjuntai (pojok atas)', 400, 400],
        ['ornament', 'ornament-side-vine.svg', 'Sulur (tepi)', 160, 600],
        ['ornament', 'ornament-cream-blossom-corner.svg', 'Bunga Krem (pojok)', 400, 400],
        ['ornament', 'ornament-palace-dusk.webp', 'Istana Senja (lapisan latar)', 1080, 1578],
        ['ornament', 'ornament-palace-gate.webp', 'Gerbang Istana', 1100, 1082],
        ['ornament', 'ornament-ionic-column.webp', 'Pilar Ionik', 360, 1431],
        ['ornament', 'ornament-cream-curtain.webp', 'Tirai Krem', 1300, 1300],
        ['ornament', 'ornament-rose-greenhouse.webp', 'Rumah Kaca Mawar (lapisan latar)', 1080, 1578],
        ['ornament', 'ornament-rose-arch.webp', 'Lengkung Mawar Peach', 1100, 1280],
        ['ornament', 'ornament-rose-bush.webp', 'Semak Mawar (tepi kiri)', 900, 937],
        ['ornament', 'ornament-hanging-blossom.webp', 'Juntaian Bunga Merah Muda', 600, 1410],
        ['ornament', 'ornament-rose-vine-corner.webp', 'Sulur Mawar (pojok)', 900, 909],
        ['card', 'card-arch-gold.svg', 'Lengkung Emas (garis, menyesuaikan kartu)', 400, 640],
        // Royal Burgundy: the template's separate components (invitefully-import/assets), each its own layer.
        ['card', 'card-royal-arch.webp', 'Lengkung Emas Ramping (bingkai kartu)', 900, 1488],
        ['ornament', 'ornament-royal-lattice.webp', 'Kisi Emas (pola latar)', 600, 964],
        ['ornament', 'ornament-royal-hanging-lantern.webp', 'Lentera Gantung Bercahaya', 640, 1127],
        ['ornament', 'ornament-royal-floral-tl.webp', 'Bunga Burgundy (pojok kiri atas)', 720, 716],
        ['ornament', 'ornament-royal-floral-tr.webp', 'Bunga Burgundy (pojok kanan atas)', 720, 716],
        ['ornament', 'ornament-royal-floral-bl.webp', 'Bunga Burgundy (pojok kiri bawah)', 720, 716],
        ['ornament', 'ornament-royal-floral-br.webp', 'Bunga Burgundy (pojok kanan bawah)', 720, 716],
        ['ornament', 'ornament-royal-divider.webp', 'Pembatas Wajik Emas', 760, 327],
        ['ornament', 'ornament-royal-rings.webp', 'Ikon Cincin Emas', 600, 454],
        ['ornament', 'ornament-royal-goblet.webp', 'Ikon Gelas Bersulang', 600, 751],
        ['person', 'person-royal-bride.svg', 'Mempelai Wanita (Hijab Krem)', 140, 160],
        ['person', 'person-royal-groom.svg', 'Mempelai Pria (Peci, Jas Burgundy)', 140, 160],
        ['gallery', 'gallery-royal-bouquet.svg', 'Buket Burgundy', 260, 220],
        ['gallery', 'gallery-royal-rings.svg', 'Cincin Emas', 260, 220],
        ['gallery', 'gallery-royal-tablepiece.svg', 'Rangkaian Meja', 260, 220],
        ['gallery', 'gallery-royal-lanterns.svg', 'Lentera di Lengkung', 260, 220],
        // Light effects of the original's CSS: a lantern glow and a light sweep.
        ['ornament', 'ornament-royal-glow.webp', 'Cahaya Lentera (lembut)', 240, 300],
        ['ornament', 'ornament-royal-shimmer.webp', 'Kilau Emas (sapuan cahaya)', 600, 1400],
        ['frame', 'frame-oval-gold.svg', 'Bingkai Oval Emas', 400, 500],
        ['frame', 'frame-oval-floral.svg', 'Bingkai Oval Bunga Melati', 400, 500],
        ['frame', 'frame-arch-gold.svg', 'Bingkai Lengkung Emas (bentuk foto: Lengkung)', 400, 500],
        ['frame', 'frame-round-cream-wreath.svg', 'Bingkai Bulat Bunga Krem (bentuk foto: Lingkaran)', 400, 400],
    ];

    public function run(): void
    {
        foreach (self::ILLUSTRATIONS as $sortOrder => [$category, $file, $name, $width, $height]) {
            Illustration::query()->firstOrCreate(
                ['disk' => null, 'path' => 'illustrations/'.$file],
                [
                    'category' => IllustrationCategory::from($category),
                    'name' => $name,
                    'width' => $width,
                    'height' => $height,
                    'sort_order' => $sortOrder,
                ],
            );
        }
    }
}
