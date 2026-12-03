<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $cats = [
            'Beras & Serealia' => ['fa-wheat-awn', 'Beras berkualitas untuk kebutuhan harian keluarga.'],
            'Minyak & Bumbu' => ['fa-bottle-droplet', 'Minyak goreng, kecap, dan bumbu dapur.'],
            'Gula & Pemanis' => ['fa-cube', 'Gula pasir dan gula aren.'],
            'Protein & Lauk' => ['fa-egg', 'Telur dan lauk praktis.'],
            'Tepung & Mie' => ['fa-bowl-rice', 'Tepung terigu dan mie instan.'],
            'Minuman' => ['fa-mug-hot', 'Kopi, teh, dan susu.'],
        ];
        $cat = [];
        foreach ($cats as $name => [$icon, $desc]) {
            $cat[$name] = Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon, 'description' => $desc]);
        }

        // [sku, nama, kategori, satuan, harga, harga diskon, stok, gambar, unggulan, online, offline, barcode]
        $rows = [
            ['HN-BRS-001', 'Beras Premium Pulen 5 kg', 'Beras & Serealia', 'pak', 72000, null, 120, 'beras-premium', true, true, true, '8990000000011'],
            ['HN-BRS-002', 'Beras Medium 10 kg', 'Beras & Serealia', 'pak', 138000, 132000, 80, 'beras-medium', true, true, true, '8990000000028'],
            ['HN-BRS-003', 'Beras Merah Organik 2 kg', 'Beras & Serealia', 'pak', 38000, null, 60, 'beras-merah', false, true, true, '8990000000035'],
            ['HN-MYK-001', 'Minyak Goreng 2 Liter', 'Minyak & Bumbu', 'pouch', 38000, null, 150, 'minyak-2l', true, true, true, '8990000000042'],
            ['HN-MYK-002', 'Minyak Goreng 1 Liter', 'Minyak & Bumbu', 'pouch', 19500, null, 200, 'minyak-1l', false, true, true, '8990000000059'],
            ['HN-MYK-003', 'Kecap Manis 550 ml', 'Minyak & Bumbu', 'botol', 21000, null, 90, 'kecap', false, true, true, '8990000000066'],
            ['HN-MYK-004', 'Garam Beryodium 250 g', 'Minyak & Bumbu', 'pak', 4500, null, 300, 'garam', false, true, true, '8990000000073'],
            ['HN-GLA-001', 'Gula Pasir 1 kg', 'Gula & Pemanis', 'kg', 17500, null, 180, 'gula-pasir', true, true, true, '8990000000080'],
            ['HN-GLA-002', 'Gula Aren 500 g', 'Gula & Pemanis', 'pak', 15000, null, 70, 'gula-aren', false, true, true, '8990000000097'],
            ['HN-PRO-001', 'Telur Ayam Ras 1 kg', 'Protein & Lauk', 'kg', 30000, null, 100, 'telur', true, true, true, '8990000000103'],
            ['HN-PRO-002', 'Sarden Kaleng 155 g', 'Protein & Lauk', 'kaleng', 14500, null, 8, 'sarden', false, true, true, '8990000000110'],
            ['HN-TPG-001', 'Tepung Terigu Serbaguna 1 kg', 'Tepung & Mie', 'kg', 13500, null, 110, 'terigu', false, true, true, '8990000000127'],
            ['HN-TPG-002', 'Mie Instan Goreng 1 Dus (40 pcs)', 'Tepung & Mie', 'dus', 118000, 112000, 50, 'mie-goreng', true, true, true, '8990000000134'],
            ['HN-MNM-001', 'Kopi Bubuk Nusantara 200 g', 'Minuman', 'pak', 22000, null, 75, 'kopi', false, true, true, '8990000000141'],
            ['HN-MNM-002', 'Teh Celup Isi 25', 'Minuman', 'kotak', 9000, null, 140, 'teh', false, true, false, '8990000000158'],
            ['HN-MNM-003', 'Susu Kental Manis 370 g', 'Minuman', 'kaleng', 12500, null, 95, 'susu-kental', false, true, true, '8990000000165'],
        ];
        foreach ($rows as [$sku, $name, $c, $unit, $price, $disc, $stock, $img, $feat, $on, $off, $bar]) {
            $p = Product::withTrashed()->updateOrCreate(['sku' => $sku], [
                'category_id' => $cat[$c]->id, 'barcode' => $bar, 'name' => $name, 'slug' => Str::slug($name), 'unit' => $unit,
                'description' => $name . '. Kualitas terjaga, harga bersahabat dari Gerai Pangan HANURA.',
                'image' => 'img/products/' . $img . '.svg', 'price' => $price, 'discount_price' => $disc, 'min_stock' => 10,
                'is_active' => true, 'is_featured' => $feat, 'sell_online' => $on, 'sell_offline' => $off,
            ]);
            if ($p->wasRecentlyCreated) {
                $p->stock = $stock;
                $p->save();
                \App\Models\StockMovement::create(['product_id' => $p->id, 'type' => 'initial', 'quantity' => $stock, 'stock_before' => 0, 'stock_after' => $stock, 'note' => 'Stok awal (seeder)']);
            }
        }

        $promo = Promotion::updateOrCreate(['name' => 'Promo Minyak Hemat'], [
            'description' => 'Diskon 10% untuk semua minyak goreng.', 'type' => 'percent', 'value' => 10,
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonths(2), 'is_active' => true,
        ]);
        $promo->products()->sync(Product::whereIn('sku', ['HN-MYK-001', 'HN-MYK-002'])->pluck('id'));
        $p2 = Promotion::updateOrCreate(['name' => 'Hemat Gula & Telur'], [
            'description' => 'Potongan Rp 1.500 per item.', 'type' => 'nominal', 'value' => 1500,
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'is_active' => true, 'usage_limit' => 500,
        ]);
        $p2->products()->sync(Product::whereIn('sku', ['HN-GLA-001', 'HN-PRO-001'])->pluck('id'));
    }
}
