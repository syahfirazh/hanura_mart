<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PacPromoProductSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $categories = [
            'beras-serealia' => Category::updateOrCreate(
                ['slug' => 'beras-serealia'],
                [
                    'name'        => 'Beras & Serealia',
                    'icon'        => 'fa-wheat-awn',
                    'description' => 'Beras berkualitas untuk kebutuhan harian keluarga.',
                ]
            ),
            'minyak-bumbu' => Category::updateOrCreate(
                ['slug' => 'minyak-bumbu'],
                [
                    'name'        => 'Minyak & Bumbu',
                    'icon'        => 'fa-bottle-droplet',
                    'description' => 'Minyak goreng, kecap, dan bumbu dapur.',
                ]
            ),
            'gula-pemanis' => Category::updateOrCreate(
                ['slug' => 'gula-pemanis'],
                [
                    'name'        => 'Gula & Pemanis',
                    'icon'        => 'fa-cube',
                    'description' => 'Gula pasir dan gula aren.',
                ]
            ),
            'protein-lauk' => Category::updateOrCreate(
                ['slug' => 'protein-lauk'],
                [
                    'name'        => 'Protein & Lauk',
                    'icon'        => 'fa-egg',
                    'description' => 'Telur dan lauk praktis.',
                ]
            ),
        ];

        $promoPac = Promotion::updateOrCreate(
            ['name' => 'Promo Borongan PAC Hemat'],
            [
                'description' => 'Potongan harga khusus pengadaan paket kebutuhan pokok warga untuk koordinator PAC.',
                'type'        => 'fixed',
                'value'       => 10000,
                'audience'    => 'pac',
                'is_active'   => true,
                'starts_at'   => $now->copy()->subDays(1),
                'ends_at'     => $now->copy()->addDays(30),
                'usage_limit' => null,
                'used_count'  => 0,
            ]
        );

        $pacProducts = [
            [
                'sku'            => 'PAC-BRS-010',
                'slug'           => 'paket-beras-pac-10kg',
                'name'           => 'Paket Beras Medium PAC (Karung 10 Kg)',
                'unit'           => 'karung',
                'category_key'   => 'beras-serealia',
                'price'          => 140000,
                'discount_price' => 132000,
                'stock'          => 200,
                'min_stock'      => 20,
                'description'    => 'Beras kualitas pilihan khusus paket distribusi warga melalui PAC.',
            ],
            [
                'sku'            => 'PAC-MNY-012',
                'slug'           => 'paket-minyak-goreng-pac-12l',
                'name'           => 'Paket Minyak Goreng PAC (Dus 12 Pouch)',
                'unit'           => 'dus',
                'category_key'   => 'minyak-bumbu',
                'price'          => 210000,
                'discount_price' => 198000,
                'stock'          => 150,
                'min_stock'      => 15,
                'description'    => 'Minyak goreng kemasan pouch khusus pengadaan borongan PAC.',
            ],
            [
                'sku'            => 'PAC-GLA-020',
                'slug'           => 'paket-gula-pasir-pac-20kg',
                'name'           => 'Paket Gula Pasir Konsumsi PAC (Karung 20 Kg)',
                'unit'           => 'karung',
                'category_key'   => 'gula-pemanis',
                'price'          => 325000,
                'discount_price' => null,
                'stock'          => 120,
                'min_stock'      => 15,
                'description'    => 'Gula pasir bersih untuk paket sembako warga binaan PAC.',
            ],
            [
                'sku'            => 'PAC-TLR-015',
                'slug'           => 'paket-telur-ayam-pac-15kg',
                'name'           => 'Paket Telur Ayam Negeri PAC (Peti 15 Kg)',
                'unit'           => 'peti',
                'category_key'   => 'protein-lauk',
                'price'          => 395000,
                'discount_price' => 375000,
                'stock'          => 100,
                'min_stock'      => 10,
                'description'    => 'Telur ayam segar khusus alokasi program sosial & borongan PAC.',
            ],
        ];

        $productIds = [];

        foreach ($pacProducts as $item) {
            $category = $categories[$item['category_key']];
            $initialStock = (int) $item['stock'];

            $product = Product::withTrashed()->updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id'    => $category->id,
                    'name'           => $item['name'],
                    'slug'           => $item['slug'] ?? Str::slug($item['name']),
                    'description'    => $item['description'],
                    'unit'           => $item['unit'],
                    'price'          => $item['price'],
                    'discount_price' => $item['discount_price'],
                    'min_stock'      => $item['min_stock'],
                    'is_active'      => true,
                    'sell_online'    => false,
                    'sell_offline'   => false,
                    'sell_pac'       => true,
                    'is_featured'    => true,
                    'deleted_at'     => null,
                ]
            );

            if ($product->wasRecentlyCreated) {
                $product->stock = $initialStock;
                $product->save();

                StockMovement::create([
                    'product_id'   => $product->id,
                    'type'         => 'initial',
                    'quantity'     => $initialStock,
                    'stock_before' => 0,
                    'stock_after'  => $initialStock,
                    'note'         => 'Stok awal PAC (seeder)',
                ]);
            }

            $productIds[] = $product->id;
        }

        $promoPac->products()->sync($productIds);
    }
}