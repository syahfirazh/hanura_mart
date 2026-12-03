# Gerai Pangan HANURA — E-Commerce, POS, Borongan PAC & Manajemen Penjualan

Aplikasi Laravel untuk penjualan pangan hemat berbranding **Partai Hanura × GPH (Gerai Pangan Hemat) × GPN (Gerai Pangan Nurani)**.
Dibangun di atas template **fertimart** (struktur, komponen UI, alur keranjang-checkout-QRIS, POS) lalu disesuaikan untuk
5 aktor yang **terpisah total** (login, rute, menu, warna, dan hak akses berbeda).

> **Status verifikasi (jujur):** kode ditulis tanpa PHP di lingkungan penyusun, sehingga **belum pernah dijalankan**.
> Telah dilakukan pemeriksaan statis (keseimbangan kurung PHP, direktif Blade, kecocokan seluruh nama rute & method controller).
> Jalankan `php artisan test` setelah instalasi — suite tes tersedia untuk seluruh alur utama. Bila ada tes gagal,
> laporkan pesan error-nya agar bisa diperbaiki. Lihat bagian [Keterbatasan](#keterbatasan--catatan-jujur).

## 1. Lima Aktor (tidak saling tumpang tindih)

| Aktor | Akun? | Pintu masuk | Area | Tampilan |
|---|---|---|---|---|
| **User / Pembeli umum** | Tidak perlu | `/` | Katalog, keranjang, checkout (Nama+NIK+telepon), QRIS, invoice, riwayat via OTP | Toko publik |
| **PAC (borongan)** | Wajib | `/pac/login`, `/pac/daftar` (menu **Borongan**) | `/pac/*` | Panel terang hijau–emas |
| **Admin DPC** | Ya | Footer → *Admin* → `/admin/login` | `/admin/*` | Sidebar merah–maroon |
| **Stokis / Gudang** | Ya (verifikasi admin) | Footer → *Stokis* → `/stokis/login`, `/stokis/daftar` | `/stokis/*` | Sidebar hijau tua |
| **Owner** | Ya | Footer → *Owner* → `/owner/login` | `/owner/*` (hanya-lihat) | Sidebar hitam–emas |

**Isolasi peran & sesi (tidak ada "kesana-kemari"):**
- Setiap area punya *guard/sesi login sendiri*: `/admin/*`, `/owner/*`, `/stokis/*`, dan situs publik + `/pac/*`. Admin, owner, stokis, dan PAC dapat **login bersamaan
  di satu browser** (mis. banyak tab) tanpa saling menimpa/mengeluarkan. Keluar (`/{peran}/logout`) hanya mengeluarkan peran itu.
- Situs publik tidak pernah "mengenali" akun admin/owner/stokis: tidak ada tombol panel di navbar, dan sesi satu peran tidak bisa dipakai membuka area peran lain
  (diarahkan ke login peran tsb; bila akun peran salah tersangkut di guard tertentu → 403 dengan tombol "Kembali ke Dashboard Saya").
- Link akses internal (Admin / Stokis / Owner) di footer **tersembunyi**; baru muncul saat kursor diarahkan ke pojok kanan-bawah footer (di layar sentuh: ketuk area itu).
- Tetap masuk: login memakai "ingat saya" (default aktif) dan masa sesi 480 menit; refresh halaman tidak membuat Anda keluar. Tujuan setelah login disimpan **per peran**.
- Owner **tidak punya** rute ubah apa pun dan tidak ada data modal/laba/margin di sistem.

## 2. Persyaratan

PHP ≥ 8.3 (ext: `mbstring, openssl, pdo_mysql, zip, xml, fileinfo, iconv, curl`), Composer 2, MySQL 8 / MariaDB 10.6+.
Node.js **tidak wajib**: Tailwind, Chart.js, Font Awesome dimuat dari CDN. (Sengaja agar bisa langsung jalan di Laragon.)
Tidak ada paket Composer tambahan di luar Laravel: pembaca Excel/Word, penulis XLSX & PDF dibuat sendiri (`app/Support`).

## 3. Instalasi (Laragon / Laravel standar)

```bash
# 1. ekstrak ZIP ke C:\laragon\www\hanura  (atau folder bebas)
cd hanura
composer install
cp .env.example .env            # Windows: copy .env.example .env
php artisan key:generate

# 2. buat database kosong "hanura_mart" di phpMyAdmin/HeidiSQL, sesuaikan DB_* di .env
php artisan migrate --seed      # tabel + dapil Kab. Sukabumi + akun demo + katalog + data contoh (termasuk 3 program contoh)
php artisan storage:link        # gambar broadcast WhatsApp

# 3. jalankan
php artisan serve               # http://127.0.0.1:8000   (Laragon: http://hanura.test)
php artisan queue:work          # antrean WhatsApp (QUEUE_CONNECTION=database). Untuk demo cepat: QUEUE_CONNECTION=sync
```

Tes otomatis (memakai SQLite in-memory, tidak menyentuh database Anda): `php artisan test`

> **Sudah pernah `migrate --seed` dari versi sebelumnya?** Cukup `php artisan migrate` (menambah `programs`, `orders.program_id`, `program_promos`,
> `warehouse_transactions`, `warehouse_transaction_items`, `program_items`, `program_stock_movements`), lalu opsional `php artisan db:seed --class=ProgramDemoSeeder` untuk program contoh.
> Setelah memperbarui kode: `php artisan optimize:clear`. Bila `.env` lama masih `SESSION_LIFETIME=120`, ubah ke `480`.
> Login lama (sesi satu peran) tidak berlaku lagi setelah pembaruan — login ulang sekali per peran.
> **Catatan migrasi Barang Program:** migrasi `2026_01_04_…` membuat promo program menempel pada barang program, sehingga tabel `program_promos` lama **dibuat ulang (promo contoh lama hilang)**,
> dan kolom `order_items.product_id` menjadi opsional (penjualan program merujuk `program_item_id`). Data penjualan lain tidak berubah. Program contoh yang sudah ada tidak diberi barang otomatis; tambahkan lewat menu Barang Program.

### Akun demo (password semua: `Hanura@2026`) — **hapus/ganti sebelum produksi**

| Role | Email | Keterangan |
|---|---|---|
| Admin DPC | `admin@hanura.test` (`admin`) | juga `admin2@hanura.test` (kasir) |
| Owner | `owner@hanura.test` | |
| Stokis aktif | `stokis@hanura.test` | Gudang Cibadak (Dapil 3) |
| Stokis aktif | `stokis2@hanura.test` | Gudang Palabuhanratu (Dapil 1) |
| Stokis menunggu verifikasi | `stokis3@hanura.test` | untuk mencoba fitur verifikasi admin |
| PAC | `pac@hanura.test`, `pac2@hanura.test`, `pac3@hanura.test` | Cibadak, Cicurug, Surade |

Login boleh dengan email **atau** username.

## 4. Mode DEMO vs Sungguhan (fungsi asli tidak dihapus)

| Fitur | Demo (default `.env.example`) | Sungguhan |
|---|---|---|
| Pembayaran QRIS | `PAYMENT_DRIVER=simulation`: QR simulasi + tombol **Simulasi Bayar** (hanya `APP_ENV=local/testing`). Alur pesanan/stok/invoice sama persis. | `PAYMENT_DRIVER=midtrans` + `MIDTRANS_SERVER_KEY`. QRIS dibuat via Core API, status **hanya** berubah lewat webhook `POST /payment/webhook/midtrans` (signature SHA-512 diverifikasi, nominal dicocokkan). Tombol simulasi otomatis hilang. |
| OTP riwayat | `OTP_DRIVER=log`: kode tampil di layar (hanya lokal) & log | `OTP_DRIVER=whatsapp` + kredensial WhatsApp (template `WHATSAPP_OTP_TEMPLATE`) |
| WhatsApp broadcast | `WHATSAPP_DRIVER=log`: antrean berjalan, penerima ditandai *Simulasi* | `WHATSAPP_DRIVER=cloud` + `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, template disetujui Meta |
| Google Maps | Tautan "Lihat di Google Maps" selalu aktif; peta tertanam bila `GOOGLE_MAPS_API_KEY` diisi | sama |

**Midtrans:** daftar di dashboard.midtrans.com → Settings → Access Keys → salin *Server Key*; atur *Payment Notification URL* ke
`https://domain-anda/payment/webhook/midtrans`. Webhook butuh URL publik (gunakan Ngrok/Cloudflare Tunnel saat uji lokal).
**WhatsApp:** buat app di developers.facebook.com → WhatsApp → API Setup; salin *Phone number ID* dan token permanen; buat template
pesan promosi `promo_hanura` (1 variabel isi pesan, header gambar opsional) dan `otp_hanura` (1 variabel kode).
**Google Maps:** console.cloud.google.com → aktifkan *Maps Embed API* → buat API key (batasi ke domain Anda).

## 5. Panduan per peran

**Pembeli umum** — Katalog → keranjang (drawer) → Checkout (Nama, NIK 16 digit, telepon valid; wajib) → QRIS (countdown, status otomatis) →
Invoice (lihat/cetak/PDF). **Riwayat Pembelian**: Nama + NIK → kode OTP ke telepon → daftar transaksi (NIK tersamar, dibatasi rate-limit).

**PAC** — Daftar (kecamatan→dapil otomatis, titik Google Maps) → belanja di katalog (mode borongan, tidak dibatasi stok toko) →
**Dokumen Warga**: unggah `.xlsx/.docx/.csv` (template tersedia) → sistem mendeteksi kolom, memvalidasi NIK/telepon/duplikat →
koreksi di tabel preview → konfirmasi → **Checkout** pilih dokumen → bayar QRIS → invoice PAC (`INV-PAC-…`) → pantau status pengiriman.

**Admin DPC** — Dashboard; Produk (online/offline/keduanya, soft delete bila ada riwayat), Kategori, Promo (otomatis di checkout, batas kuota), Stok,
**POS Kasir** (cari/scan barcode, tunai/QRIS, struk), Transaksi (filter jenis/status/tanggal), Pelanggan (opt-out), PAC, Data Warga,
**Pesanan Borongan** (pilih stokis—dapil sama ditandai, cek kecukupan stok—kirim, pantau, lihat foto bukti), Stokis (verifikasi), WhatsApp, Laporan, Pengaturan (relasi dapil–kecamatan, audit log).

**Program (Admin → menu *Program*)** — fitur event/bazar partai di daerah, **sepenuhnya terpisah** dari toko online dan POS kasir offline.
Admin membuat program (nama, tanggal mulai/selesai, jam, tempat, kecamatan→dapil otomatis, alamat, titik Google Maps, penanggung jawab, status).
- **Barang Program (CRUD sendiri)**: tiap program punya daftar barang, harga, dan **stok bawaan** sendiri (tambah / edit / hapus, foto opsional, barcode, aktif/nonaktif).
  Barang yang dibawa ke bazar tidak harus ada di produk toko, dan perubahan di sini **tidak** memengaruhi produk online / POS toko (tabel `program_items` terpisah).
  Barang yang sudah pernah terjual saat dihapus hanya diarsipkan (riwayat tetap utuh). Perubahan stok tercatat (`program_stock_movements`).
- **Promo Program (CRUD sendiri)**: promo (persen/nominal) menempel pada **barang program**, satu promo per barang; bisa diatur dari halaman program maupun dari layar kasir.
- **Kasir Program** (`/admin/program/{id}/kasir`, program berstatus **Aktif**): hanya menjual barang program ini; kolom kanan keranjang, total qty, subtotal/diskon/total,
  bayar **Tunai** atau **QRIS** (QRIS dapat disimulasikan di mode demo), struk. Dari layar kasir tersedia tombol **Kelola Barang Program** dan **Kelola Promo Program** (tambah/ubah/hapus tanpa meninggalkan kasir).
- Penjualan memakai `channel=program` + `program_id`, nomor `PRG-…`/`INV-PRG-…`, **mengurangi stok barang program (bukan stok toko)**, dan tidak masuk laporan POS/online/borongan maupun total dashboard.
  Transaksi program dapat dibatalkan dari halaman program (stok barang program kembali, ditandai refund). Program yang punya transaksi tidak bisa dihapus (ubah status ke Selesai/Dibatalkan).

**Stokis — Kasir Gudang & Invoice Stokis** (menu *Kasir Gudang*, *Riwayat Gudang*, *Stok Gudang*):
layar bergaya kasir — daftar barang di kiri (tombol **+**), **pratinjau barang** di kanan (ubah qty, hapus, kosongkan).
Mode **Barang Keluar** *wajib* memilih tujuan **PAC** atau **DPC** (PAC: pilih PAC, dapil yang sama ditandai ★; DPC: stok toko DPC otomatis bertambah).
Opsional **muat dari pesanan borongan**: barang & PAC terisi sesuai pesanan; boleh dikirim bertahap, dibatasi sisa pesanan. Mode **Barang Masuk** menambah stok gudang.
Setiap simpan menerbitkan **Invoice Stokis** (HTML cetak + PDF berlogo, ada kolom tanda tangan) sebagai bukti. Riwayat dapat difilter jenis/tujuan (PAC/DPC)/tanggal.
Terhubung ke pesanan: status **Dalam Pengiriman** baru bisa dipilih setelah barang sesuai pesanan lengkap disiapkan (stok gudang berkurang saat Invoice Stokis terbit);
admin tidak dapat membatalkan distribusi yang barangnya sudah disiapkan. Admin dapat melihat/mencetak Invoice Stokis dari menu Stokis → Detail.

**Stokis** — Daftar → tunggu verifikasi admin → Dashboard; Pesanan Borongan (konfirmasi → proses → pengiriman → selesai **wajib foto bukti**; tombol WhatsApp PAC & lokasi);
Manajemen Stok gudang sendiri (masuk/keluar/set + riwayat). Stok gudang berkurang otomatis saat status *Dalam Pengiriman*.

**Owner** — menu **Program**: daftar semua program dengan total pendapatan/transaksi/qty (filter status, tanggal, nama), lalu halaman laporan per program:
total pendapatan, jumlah transaksi, produk terjual (qty), rata-rata, tunai vs QRIS, diskon, rincian produk laku, **barang program: dibawa / terjual / sisa**, **promo program & dampaknya (terjual + total potongan)**,
per kasir, dan daftar transaksi. **Hanya tabel/angka, tanpa grafik, hanya-lihat.**
Selain itu: Dashboard (penjualan, tren, komposisi online/POS/borongan, per dapil/kecamatan, performa stokis & admin), **Ranking PAC** (👑 emas/perak/perunggu;
urut total/frekuensi/jumlah barang), Transaksi, Laporan (harian/mingguan/bulanan/tahunan/rentang, filter PAC/stokis/dapil/kecamatan) → **PDF**, **Excel**, cetak.

## 6. Arsitektur singkat

- `app/Services`: `OrderService` (harga dihitung ulang server, markPaid idempoten, invoice, stok), `PaymentGateway`, `CartService`, `StockService` (toko & gudang),
  `WargaImportService`, `DistributionService` (state machine + riwayat), `WhatsappService` + `Jobs/SendWhatsappRecipient` (antrean, jeda, batas harian, retry, opt-out),
  `OtpService`, `ReportService`, `ReportPdf`, `InvoiceService`, `RegistrationService`.
- `app/Support`: `DocReader` (xlsx/docx/csv), `SimpleXlsx` (tulis xlsx), `SimplePdf` (tulis PDF), `Fmt`, `Geo`, `Audit`, `Panel` (menu & tema per role).
- Database: `migrations` (±40 tabel: roles/users, dapils/districts, categories/products/promotions, customers/consent_records, pac_profiles, stokis_profiles/warehouses/warehouse_stocks,
  programs, carts/orders(+program_id)/order_items/payments/transactions/invoices, stock_movements, warga_imports/rows/warga, distribution_*, shipment_proofs, whatsapp_*, otp_codes, audit_logs, notification_logs).
- Data dapil: `RegionSeeder` — **6 dapil, 47 kecamatan** Kabupaten Sukabumi (DPRD Pemilu 2024, sumber KPU/PKPU 6/2023). Jumlah kursi tidak diisi (tidak diverifikasi). Dapat diubah di *Admin → Pengaturan*.

Catatan interpretasi: permintaan "admin dapat mengatur stok gudang seperti kasir" diwujudkan sebagai *Kasir Gudang* milik **stokis** (pengelola gudang); admin tetap melihat stok gudang & Invoice Stokis (hanya-lihat).

Penyederhanaan yang disengaja (lebih efisien dari daftar tabel di brief): POS memakai tabel `orders` dengan `channel=pos` (bukan `pos_transactions` terpisah) agar
semua transaksi otomatis ada di satu laporan; relasi kecamatan–dapil memakai kolom `districts.dapil_id`; `invoice_items` memakai `order_items`.

## 7. Keamanan yang diterapkan

CSRF, password di-hash, RBAC middleware, validasi server, rate-limit (login, checkout, OTP, riwayat, upload), NIK **dienkripsi** + HMAC untuk pencarian & hanya tampil 4 digit terakhir,
OTP di-hash/kedaluwarsa/dibatasi percobaan, berkas warga & foto bukti di disk **privat** (diakses lewat route berotorisasi), validasi ekstensi + magic-byte,
signature webhook + validasi nominal, token akses invoice/pembayaran, pesan error generik pada pencarian riwayat, header keamanan, audit log, tanpa `eval`/raw SQL dari input.

## 8. Troubleshooting

| Gejala | Solusi |
|---|---|
| `Class "ZipArchive" not found` | Aktifkan `extension=zip` di php.ini (Laragon: Menu → PHP → Extensions → zip) |
| `No application encryption key` | `php artisan key:generate` |
| Gambar broadcast WA tidak tampil | `php artisan storage:link` |
| Pesan WA tetap "Antre" | jalankan `php artisan queue:work` (atau `QUEUE_CONNECTION=sync`) |
| Tombol "Simulasi Bayar" tidak ada | pastikan `APP_ENV=local` dan `PAYMENT_DRIVER=simulation` |
| CDN tidak termuat (tampilan polos) | butuh internet untuk Tailwind/Font Awesome/Chart.js |
| `.xls` lama gagal dibaca | simpan ulang sebagai `.xlsx` (format biner BIFF tidak didukung tanpa library) |
| Reset total | `php artisan migrate:fresh --seed` |

## Keterbatasan & catatan jujur

1. **Belum dijalankan** (tidak ada PHP saat penyusunan) — jalankan `php artisan test` dan periksa halaman satu per satu.
2. Pembayaran Midtrans & WhatsApp Cloud API **terimplementasi tetapi belum diuji terhadap server asli** (butuh kredensial Anda).
3. `.xls` biner lama tidak terbaca otomatis (pesan error ramah + template `.xlsx` disediakan).
4. PDF dibuat tanpa library: tampilan sederhana (teks/tabel) namun kini berkop logo Hanura + GPH | GPN (invoice, laporan, Invoice Stokis). Versi cetak HTML tersedia sebagai alternatif.
5. Aset (Tailwind dsb.) via CDN: perlu internet; untuk produksi sebaiknya di-build lokal.
6. Stok borongan PAC dipenuhi dari **gudang stokis** (stok toko tidak berkurang); kecukupan dicek admin saat memilih stokis & divalidasi saat pengiriman.
