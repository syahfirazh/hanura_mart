<?php

use App\Services\OrderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Menandai pesanan online yang belum dibayar melewati batas waktu sebagai kedaluwarsa
Artisan::command('orders:expire', function (OrderService $orders) {
    $n = $orders->expireStale();
    $this->info("{$n} pesanan ditandai kedaluwarsa.");
})->purpose('Tandai pesanan yang melewati batas pembayaran sebagai kedaluwarsa');

Schedule::command('orders:expire')->everyFiveMinutes();

// Backup database harian (aktif bila scheduler berjalan: php artisan schedule:work)
Schedule::command('db:backup')->dailyAt('02:00');
