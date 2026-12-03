<?php

return [

    /* Identitas aplikasi */
    'name'     => env('STORE_NAME', 'Gerai Pangan Nurani'),
    'short'    => env('STORE_SHORT', 'GPN'),
    'tagline'  => env('STORE_TAGLINE', 'Gerai Pangan Nurani'),
    'logo'     => env('STORE_LOGO', 'img/brand/gpn.png'),
    'address'  => env('STORE_ADDRESS', 'Jl. Subangjaya Blok 68A, Kel. Subangjaya, Kec. Cikole, Kota Sukabumi, Jawa Barat 43112'),
    'phone'    => env('STORE_PHONE', '+62 831-8747-4308'),
    'email'    => env('STORE_EMAIL', 'halo@geraipangannurani.id'),
    // Nomor WhatsApp admin / contact person (format internasional tanpa +)
    'whatsapp' => env('STORE_WHATSAPP', '6283187474308'),

    /* Checkout */
    'payment_expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 15),
    'low_stock_default'      => 10,
    'extra_fee'              => (int) env('EXTRA_FEE', 0),

    /* Payment gateway QRIS: "simulation" (demo, tanpa API key) atau "midtrans" (sungguhan) */
    'payment' => [
        'driver'        => env('PAYMENT_DRIVER', 'simulation'),
        'server_key'    => env('MIDTRANS_SERVER_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'acquirer'      => env('MIDTRANS_QRIS_ACQUIRER', 'gopay'),
    ],

    /* WhatsApp Business Cloud API (Meta). driver: "log" (demo) atau "cloud" (sungguhan) */
    'whatsapp_api' => [
        'driver'          => env('WHATSAPP_DRIVER', 'log'),
        'token'           => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'template'        => env('WHATSAPP_TEMPLATE', 'promo_gpn'),
        'language'        => env('WHATSAPP_TEMPLATE_LANG', 'id'),
        'version'         => env('WHATSAPP_API_VERSION', 'v21.0'),
        // jeda antar pesan (detik) dan batas kirim per hari -> mencegah blokir/spam
        'gap_seconds'     => (int) env('WHATSAPP_GAP_SECONDS', 2),
        'daily_limit'     => (int) env('WHATSAPP_DAILY_LIMIT', 500),
    ],

    /* OTP verifikasi riwayat pembelian. driver: "log" (OTP ditampilkan di log & layar demo) atau "whatsapp" */
    'otp' => [
        'driver'    => env('OTP_DRIVER', 'log'),
        'ttl'       => (int) env('OTP_TTL_MINUTES', 5),
        'demo_show' => (bool) env('OTP_DEMO_SHOW', true), // tampilkan OTP di layar HANYA bila APP_ENV=local
    ],

    /* Google Maps (opsional). Tanpa API key, peta tetap memakai tautan Google Maps biasa. */
    'maps_key' => env('GOOGLE_MAPS_API_KEY'),

    /* Unggah dokumen warga */
    'import' => [
        'max_kb'   => 4096,
        'max_rows' => 2000,
    ],

    'consent_text' => env(
        'STORE_CONSENT_TEXT',
        'Saya bersedia menerima informasi promo, diskon, dan penawaran produk dari Gerai Pangan Nurani melalui WhatsApp. Persetujuan dapat dicabut kapan saja.'
    ),
];