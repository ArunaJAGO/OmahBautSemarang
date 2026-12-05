<?php

namespace Database\Seeders;

use App\Models\ObProduct;
use Illuminate\Database\Seeder;

class ObProductSeeder extends Seeder
{
    /**
     * Seed the 6 catalog products into ob_products.
     */
    public function run(): void
    {
        $products = [
            [
                'category' => 'screw',
                'name' => 'Screw Baja Ringan (Self-Drilling Screws)',
                'brand' => "NAGA BOLT & FUJI FASTENER'S",
                'brand_tag' => 'NAGA / FUJI',
                'head_style' => 'Hex Washer Head / Wafer Head Drill',
                'description' => 'Sekrup mata bor tajam khusus baja ringan / truss galvalum. Tembus profil baja tebal dengan cepat tanpa perlu dilubangi terlebih dahulu.',
                'specifications' => [
                    'sizes' => '10x16 mm, 10x19 mm, 12x20 mm, 12x25 mm',
                    'packing' => 'Tersedia Eceran per-biji & Dus Pabrik (1.000 pcs)',
                    'highlights' => [
                        'Ujung bor super tajam anti meleset',
                        'Flange hex head mengunci kokoh dengan kunci sok 8mm',
                        'Lapisan Zinc Plating putih anti korosi tinggi',
                    ],
                    'theme' => 'red',
                    'badge_color' => 'bg-red-700 text-white',
                    'wa_text' => 'Halo Admin Omah Baut Semarang, saya mau tanya stok dan harga untuk Screw Baja Ringan (Self-Drilling Screws) merk NAGA BOLT / FUJI FASTENER\'S. Berapa harga per dus dan eceran?',
                ],
                'stock_status' => ObProduct::STOCK_READY,
                'avg_cost_price' => 0,
                'sort_order' => 1,
            ],
            [
                'category' => 'screw',
                'name' => 'Screw Roofing (Kepala Karet / EPDM Seal)',
                'brand' => "NAGA BOLT & FUJI FASTENER'S",
                'brand_tag' => 'NAGA / FUJI',
                'head_style' => 'Hex Head + High-Grade Rubber Ring (EPDM)',
                'description' => 'Sekrup atap dilengkapi ring karet EPDM elastis berkualitas tinggi untuk mencegah kebocoran air hujan dan rembesan pada gelombang atap seng/spandek.',
                'specifications' => [
                    'sizes' => '12x25 mm, 12x35 mm, 12x50 mm, 12x70 mm',
                    'packing' => 'Dus Pabrik (500 - 1.000 pcs) & Eceran',
                    'highlights' => [
                        'Karet EPDM tebal tahan cuaca panas & anti getas',
                        'Mata bor tajam melubangi atap spandek seketika',
                        'Drat dalam mengikat kencang pada rangka atap',
                    ],
                    'theme' => 'red',
                    'badge_color' => 'bg-red-700 text-white',
                    'wa_text' => 'Halo Admin Omah Baut Semarang, saya mau cek harga dan ketersediaan stok Screw Roofing kepala karet merk NAGA / FUJI ukuran 12x50 / 12x70. Mohon infonya ya.',
                ],
                'stock_status' => ObProduct::STOCK_READY,
                'avg_cost_price' => 0,
                'sort_order' => 2,
            ],
            [
                'category' => 'screw',
                'name' => 'Screw Gipsum (Ulir Tajam Hitam / Drywall)',
                'brand' => "NAGA BOLT & FUJI FASTENER'S",
                'brand_tag' => 'NAGA / FUJI',
                'head_style' => 'Bugle Head (+) Black Phosphate Finish',
                'description' => 'Sekrup gipsum hitam dengan ujung sangat runcing dan ulir mikro halus. Kepala trompet rata dengan permukaan gypsum tanpa merusak lapisan kertas.',
                'specifications' => [
                    'sizes' => '6x1" (25mm), 6x1-1/4" (32mm), 6x1-1/2" (40mm), 6x2" (50mm)',
                    'packing' => 'Dus isi 600 - 1.000 pcs & Eceran',
                    'highlights' => [
                        'Lapisan Black Phosphate anti karat untuk plafon interior',
                        'Ujung jarum tajam langsung tembus hollow galvalum',
                        'Mata obeng plus presisi tidak gampang aus',
                    ],
                    'theme' => 'dark',
                    'badge_color' => 'bg-zinc-800 text-white',
                    'wa_text' => 'Halo Admin Omah Baut Semarang, saya mau tanya stok Screw Gipsum hitam ukuran 6x1 dan 6x1-1/4 merk NAGA / FUJI untuk kebutuhan proyek plafon. Ready stok berapa dus?',
                ],
                'stock_status' => ObProduct::STOCK_READY,
                'avg_cost_price' => 0,
                'sort_order' => 3,
            ],
            [
                'category' => 'dynabolt',
                'name' => 'Dynabolt Beton LHC (Anchor Bolt Ekspansi)',
                'brand' => 'LHC',
                'brand_tag' => 'LHC ASLI',
                'head_style' => 'Heavy Duty Hex Nut + Spring Washer + Steel Sleeve',
                'description' => 'Baut tanam angkur beton merk LHC original. Dilengkapi selongsong baja ekspansi bergerigi yang mengembang kuat saat mur dikencangkan.',
                'specifications' => [
                    'sizes' => 'M8x40, M8x65, M10x50, M10x77, M10x100, M12x60, M12x99, M12x129, M16x120',
                    'packing' => 'Kotak Pabrik & Satuan Eceran Bebas Pilih Ukuran',
                    'highlights' => [
                        'Baja padat mutu tinggi tahan tarikan beban berat',
                        'Daya cengkeram maksimal pada cor semen & dinding bata',
                        'Ideal untuk dudukan tiang kanopi, pagar besi, dan bracket',
                    ],
                    'theme' => 'yellow',
                    'badge_color' => 'bg-amber-600 text-white',
                    'wa_text' => 'Halo Admin Omah Baut Semarang, saya ingin konsultasi ukuran dan tanya harga Dynabolt LHC untuk beton. Mohon info pricelist dan stoknya.',
                ],
                'stock_status' => ObProduct::STOCK_READY,
                'avg_cost_price' => 0,
                'sort_order' => 4,
            ],
            [
                'category' => 'insulation',
                'name' => 'Aluminium Foil Atap (Single & Double Sided)',
                'brand' => 'Insulation Grade Woven',
                'brand_tag' => 'PREMIUM WOVEN',
                'head_style' => 'Roll Lembaran Anyaman Serat Woven Kuat',
                'description' => 'Lapisan penolak radiasi sinar infra merah matahari untuk dipasang di bawah genteng / atap spandek. Meredam kenaikan suhu ruangan secara signifikan.',
                'specifications' => [
                    'sizes' => 'Lebar 1.2 Meter x Panjang 50 Meter / Roll',
                    'packing' => 'Roll Tersegel Pabrik & Eceran Meteran',
                    'highlights' => [
                        'Memantulkan radiasi panas matahari hingga 95%',
                        'Struktur diperkuat anyaman woven, kuat ditarik tidak robek',
                        'Tersedia tipe Single Sided (hemat) & Double Sided (maksimal)',
                    ],
                    'theme' => 'silver',
                    'badge_color' => 'bg-slate-700 text-white',
                    'wa_text' => 'Halo Admin Omah Baut Semarang, saya butuh Aluminium Foil untuk peredam panas atap (Single / Double Sided). Apakah ada stok roll dan berapa harga per rollnya?',
                ],
                'stock_status' => ObProduct::STOCK_READY,
                'avg_cost_price' => 0,
                'sort_order' => 5,
            ],
            [
                'category' => 'insulation',
                'name' => 'Bubble Foil Insulation (Peredam Panas & Suara)',
                'brand' => 'Thermal Air Barrier',
                'brand_tag' => 'DOUBLE IMPACT',
                'head_style' => 'Double Metalize Layer + Dense Air Cushion Bubble',
                'description' => 'Solusi ganda penolak panas sekaligus peredam suara berisik air hujan pada atap seng / spandek kanopi dengan bantalan gelembung udara rapat.',
                'specifications' => [
                    'sizes' => 'Tebal 4mm & 8mm (Lebar 1.2m x Roll)',
                    'packing' => 'Kemasan Roll Utuh & Meteran',
                    'highlights' => [
                        'Meredam suara bising tetesan air hujan secara dramatis',
                        'Memblokir rambatan panas konduksi dan radiasi sinar UV',
                        'Tampilan rapi dan bersih untuk plafon terbuka/ekspos',
                    ],
                    'theme' => 'cyan',
                    'badge_color' => 'bg-teal-700 text-white',
                    'wa_text' => 'Halo Admin Omah Baut Semarang, saya ingin tanya harga Bubble Foil peredam panas & suara hujan untuk atap kanopi spandek. Mohon info ketebalan dan harganya.',
                ],
                'stock_status' => ObProduct::STOCK_READY,
                'avg_cost_price' => 0,
                'sort_order' => 6,
            ],
        ];

        foreach ($products as $product) {
            ObProduct::updateOrCreate(
                ['name' => $product['name']],
                $product
            );
        }
    }
}
