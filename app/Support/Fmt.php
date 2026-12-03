<?php

namespace App\Support;

/**
 * Helper format tampilan (Rupiah, penyamaran data pribadi, validasi NIK/telepon).
 */
class Fmt
{
    public const PHONE_REGEX = '/^(\+62|62|0)8[1-9][0-9]{7,11}$/';

    public static function rp(int|float|null $n): string
    {
        return 'Rp ' . number_format((float) ($n ?? 0), 0, ',', '.');
    }

    public static function num(int|float|null $n): string
    {
        return number_format((float) ($n ?? 0), 0, ',', '.');
    }

    /** 081234567890 => 0812*****890 */
    public static function maskPhone(?string $phone): string
    {
        $phone = (string) $phone;
        $len = strlen($phone);
        if ($len <= 7) {
            return str_repeat('*', $len);
        }
        return substr($phone, 0, 4) . str_repeat('*', $len - 7) . substr($phone, -3);
    }

    /** NIK hanya boleh tampil 4 digit terakhir */
    public static function maskNik(?string $last4): string
    {
        return str_repeat('*', 12) . ($last4 ?? '****');
    }

    public static function validNik(?string $nik): bool
    {
        return (bool) preg_match('/^[0-9]{16}$/', (string) $nik);
    }

    public static function validPhone(?string $phone): bool
    {
        return (bool) preg_match(self::PHONE_REGEX, preg_replace('/[\s\-]+/', '', (string) $phone));
    }

    /** Normalisasi nomor Indonesia ke format internasional tanpa '+' (62812...) */
    public static function normalizePhone(string $phone): string
    {
        $p = preg_replace('/[^0-9+]/', '', $phone);
        $p = ltrim($p, '+');
        if (str_starts_with($p, '0')) {
            $p = '62' . substr($p, 1);
        } elseif (str_starts_with($p, '8')) {
            $p = '62' . $p;
        }
        return $p;
    }

    /** Tampilan lokal: 6281234 => 081234 */
    public static function localPhone(?string $phone): string
    {
        $p = (string) $phone;
        return str_starts_with($p, '62') ? '0' . substr($p, 2) : $p;
    }

    public static function pct(float|int $now, float|int $prev): ?float
    {
        if ($prev == 0) {
            return $now == 0 ? 0.0 : null;
        }
        return round((($now - $prev) / $prev) * 100, 1);
    }

    /** Apakah pengunjung saat ini PAC (pembeli borongan)? */
    public static function bulk(): bool
    {
        return (bool) auth()->user()?->isPac();
    }
}
