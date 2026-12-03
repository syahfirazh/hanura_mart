<?php

namespace App\Services;

use App\Models\ConsentRecord;
use App\Models\Dapil;
use App\Models\District;
use App\Models\PacProfile;
use App\Models\Role;
use App\Models\StokisProfile;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Fmt;
use App\Support\Geo;
use Illuminate\Support\Facades\DB;

/**
 * Registrasi akun PAC (aktif langsung) dan Stokis (menunggu verifikasi admin).
 */
class RegistrationService
{
    public function registerPac(array $d, ?string $ip = null): User
    {
        return DB::transaction(function () use ($d, $ip) {
            $district = District::findOrFail($d['district_id']);
            [$lat, $lng] = $this->coords($d);
            $roleId = Role::firstOrCreate(['name' => 'pac'], ['label' => 'PAC'])->id;

            $user = User::create([
                'role_id'   => $roleId,
                'name'      => $d['coordinator_name'],
                'email'     => strtolower($d['email']),
                'username'  => !empty($d['username']) ? strtolower($d['username']) : null,
                'phone'     => Fmt::normalizePhone($d['phone']),
                'password'  => $d['password'],
                'is_active' => true,
            ]);
            PacProfile::create([
                'user_id'           => $user->id,
                'pac_name'          => $d['pac_name'],
                'coordinator_name'  => $d['coordinator_name'],
                'phone'             => Fmt::normalizePhone($d['phone']),
                'district_id'       => $district->id,
                'dapil_id'          => $district->dapil_id,
                'address'           => $d['address'],
                'latitude'          => $lat,
                'longitude'         => $lng,
                'maps_url'          => $d['maps_url'] ?? null,
                'wa_consent'        => !empty($d['wa_consent']),
                'terms_accepted_at' => now(),
            ]);
            if (!empty($d['wa_consent'])) {
                ConsentRecord::create([
                    'user_id'      => $user->id,
                    'channel'      => 'whatsapp',
                    'granted'      => true,
                    'consent_text' => (string) config('hanura.consent_text'),
                    'ip_address'   => $ip,
                ]);
            }
            return $user;
        });
    }

    public function registerStokis(array $d): User
    {
        return DB::transaction(function () use ($d) {
            $district = District::findOrFail($d['district_id']);
            [$lat, $lng] = $this->coords($d);
            $roleId = Role::firstOrCreate(['name' => 'stokis'], ['label' => 'Stokis / Gudang'])->id;
            $phone = Fmt::normalizePhone($d['phone']);

            $user = User::create([
                'role_id'   => $roleId,
                'name'      => $d['stokis_name'],
                'email'     => strtolower($d['email']),
                'username'  => !empty($d['username']) ? strtolower($d['username']) : null,
                'phone'     => $phone,
                'password'  => $d['password'],
                'is_active' => false, // menunggu verifikasi admin
            ]);
            StokisProfile::create([
                'user_id'     => $user->id,
                'stokis_name' => $d['stokis_name'],
                'phone'       => $phone,
            ]);
            Warehouse::create([
                'user_id'     => $user->id,
                'name'        => $d['warehouse_name'],
                'phone'       => $phone,
                'district_id' => $district->id,
                'dapil_id'    => $district->dapil_id,
                'address'     => $d['address'],
                'latitude'    => $lat,
                'longitude'   => $lng,
                'maps_url'    => $d['maps_url'] ?? null,
            ]);
            return $user;
        });
    }

    /** Koordinat dari input manual, atau diekstrak dari tautan Google Maps. */
    protected function coords(array $d): array
    {
        $lat = isset($d['latitude']) && $d['latitude'] !== '' ? (float) $d['latitude'] : null;
        $lng = isset($d['longitude']) && $d['longitude'] !== '' ? (float) $d['longitude'] : null;
        if ($lat === null || $lng === null) {
            [$lat, $lng] = Geo::parseUrl($d['maps_url'] ?? null);
        }
        return [$lat, $lng];
    }

    /** Peta dapil otomatis dari kecamatan (dipakai endpoint AJAX). */
    public static function dapilFor(int $districtId): ?Dapil
    {
        return District::with('dapil')->find($districtId)?->dapil;
    }
}