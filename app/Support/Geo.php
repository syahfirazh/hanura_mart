<?php

namespace App\Support;

/**
 * Tautan & peta Google Maps untuk lokasi PAC / gudang.
 */
class Geo
{
    /** Koordinat > URL Google Maps yang ditempel > pencarian alamat. */
    public static function link($lat, $lng, ?string $url, ?string $address): string
    {
        if ($lat !== null && $lng !== null && $lat !== '' && $lng !== '') {
            return 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng);
        }
        if ($url && preg_match('#^https?://#i', $url)) {
            return $url;
        }
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode((string) $address);
    }

    /** URL embed peta (butuh GOOGLE_MAPS_API_KEY). Mengembalikan null bila tidak tersedia. */
    public static function embed($lat, $lng, ?string $address): ?string
    {
        $key = config('hanura.maps_key');
        if (!$key) {
            return null;
        }
        $q = ($lat !== null && $lng !== null && $lat !== '' && $lng !== '') ? $lat . ',' . $lng : (string) $address;
        return 'https://www.google.com/maps/embed/v1/place?key=' . rawurlencode($key) . '&q=' . rawurlencode($q);
    }

    /** Ekstrak koordinat dari tautan Google Maps (…@-6.92,106.93,… atau ?q=lat,lng). */
    public static function parseUrl(?string $url): array
    {
        if (!$url) {
            return [null, null];
        }
        if (preg_match('/@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/', $url, $m)
            || preg_match('/[?&](?:q|ll|query)=(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)/', $url, $m)
            || preg_match('/!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/', $url, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }
        return [null, null];
    }
}
