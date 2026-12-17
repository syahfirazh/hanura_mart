<?php

namespace App\Support;

/**
 * Konfigurasi panel per role: judul, warna, dan menu sidebar.
 * Setiap role memiliki menu & tampilan sendiri (tidak ada menu yang dipakai bersama).
 */
class Panel
{
    public static function for(string $role): array
    {
        return match ($role) {
            'admin' => [
                'title' => 'Admin DPC', 'icon' => 'fa-user-shield', 'home' => route('admin.dashboard'),
                'side' => 'bg-gradient-to-b from-[#4a0e14] to-[#1d0508] text-red-50', 'muted' => 'text-red-200/60',
                'active' => 'bg-hred text-white shadow-lg shadow-black/30', 'hover' => 'hover:bg-white/10', 'chip' => 'bg-hred',
                'menu' => [
                    ['Dashboard', route('admin.dashboard'), 'admin.dashboard', 'fa-gauge'],
                    ['POS Kasir', route('admin.pos'), 'admin.pos*', 'fa-cash-register'],
                    ['Program', route('admin.programs.index'), 'admin.programs.*', 'fa-flag'],
                    ['Produk', route('admin.products.index'), 'admin.products.*', 'fa-boxes-stacked'],
                    ['Kategori', route('admin.categories.index'), 'admin.categories.*', 'fa-tags'],
                    ['Promo', route('admin.promos.index'), 'admin.promos.*', 'fa-percent'],
                    ['Stok', route('admin.stock'), 'admin.stock', 'fa-warehouse'],
                    ['Transaksi', route('admin.orders.index'), 'admin.orders.*', 'fa-receipt'],
                    ['Pesanan Borongan', route('admin.borongan.index'), 'admin.borongan.*', 'fa-truck-ramp-box'],
                    ['Pelanggan', route('admin.customers.index'), 'admin.customers.*', 'fa-users'],
                    ['PAC', route('admin.pacs.index'), 'admin.pacs.*', 'fa-people-group'],
                    ['Data Warga', route('admin.warga'), 'admin.warga*', 'fa-address-book'],
                    ['Stokis', route('admin.stokis.index'), 'admin.stokis.*', 'fa-store'],
                    ['WhatsApp', route('admin.whatsapp.index'), 'admin.whatsapp.*', 'fa-brands fa-whatsapp'],
                    ['Laporan', route('admin.reports'), 'admin.reports*', 'fa-file-lines'],
                    ['Pengaturan', route('admin.settings'), 'admin.settings*', 'fa-gear'],
                ],
            ],
            'stokis' => [
                'title' => 'Stokis / Gudang', 'icon' => 'fa-warehouse', 'home' => route('stokis.dashboard'),
                'side' => 'bg-gradient-to-b from-[#0f4a2b] to-[#06210f] text-emerald-50', 'muted' => 'text-emerald-200/60',
                'active' => 'bg-[#9be37a] text-[#06210f] shadow-lg shadow-black/30', 'hover' => 'hover:bg-white/10', 'chip' => 'bg-emerald-600',
                'menu' => [
                    ['Dashboard', route('stokis.dashboard'), 'stokis.dashboard', 'fa-gauge-high'],
                    ['Pesanan Borongan', route('stokis.orders'), 'stokis.orders*', 'fa-clipboard-list'],
                    ['Kasir Gudang', route('stokis.gudang'), 'stokis.gudang', 'fa-cart-flatbed'],
                    ['Riwayat Gudang', route('stokis.gudang.history'), 'stokis.gudang.*', 'fa-file-invoice'],
                    ['Stok Gudang', route('stokis.stock'), 'stokis.stock*', 'fa-boxes-packing'],
                    ['Riwayat Distribusi', route('stokis.history'), 'stokis.history', 'fa-clock-rotate-left'],
                    ['Profil Gudang', route('stokis.profile'), 'stokis.profile*', 'fa-location-dot'],
                ],
            ],
            'owner' => [
                'title' => 'Owner', 'icon' => 'fa-crown', 'home' => route('owner.dashboard'),
                'side' => 'bg-gradient-to-b from-[#1c170c] to-[#0a0804] text-amber-50', 'muted' => 'text-amber-200/50',
                'active' => 'bg-gold text-[#1c170c] shadow-lg shadow-black/40', 'hover' => 'hover:bg-white/10', 'chip' => 'bg-gold text-[#1c170c]',
                'menu' => [
                    ['Dashboard', route('owner.dashboard'), 'owner.dashboard', 'fa-chart-line'],
                    ['Program', route('owner.programs.index'), 'owner.programs.*', 'fa-flag'],
                    ['Ranking PAC', route('owner.ranking'), 'owner.ranking', 'fa-ranking-star'],
                    ['Performa', route('owner.performance'), 'owner.performance', 'fa-gauge-simple-high'],
                    ['Transaksi', route('owner.transactions'), 'owner.transactions*', 'fa-receipt'],
                    ['Data Warga', route('owner.warga'), 'owner.warga*', 'fa-address-book'],
                    ['WhatsApp', route('owner.whatsapp.index'), 'owner.whatsapp.*', 'fa-brands fa-whatsapp'],
                    ['Laporan', route('owner.reports'), 'owner.reports*', 'fa-file-lines'],
                    ['Aktivitas', route('owner.activity'), 'owner.activity', 'fa-clock-rotate-left'],
                ],
            ],
            default => [ // pac
                'title' => 'PAC Borongan', 'icon' => 'fa-people-group', 'home' => route('pac.dashboard'),
                'side' => 'bg-white text-forest border-r border-gold/30', 'muted' => 'text-slate-400',
                'active' => 'bg-forest text-white shadow-lg shadow-forest/20', 'hover' => 'hover:bg-lime/40', 'chip' => 'bg-gold text-forest',
                'menu' => [
                    ['Dashboard', route('pac.dashboard'), 'pac.dashboard', 'fa-house'],
                    ['Belanja Borongan', route('shop.index'), 'shop.*', 'fa-basket-shopping'],
                    ['Dokumen Warga', route('pac.warga'), 'pac.warga*', 'fa-file-excel'],
                    ['Checkout', route('pac.checkout'), 'pac.checkout*', 'fa-qrcode'],
                    ['Riwayat Transaksi', route('pac.orders'), 'pac.orders*', 'fa-receipt'],
                    ['Profil Koordinator', route('pac.profile'), 'pac.profile*', 'fa-id-card'],
                ],
            ],
        };
    }
}