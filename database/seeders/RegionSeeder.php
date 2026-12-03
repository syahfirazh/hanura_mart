<?php

namespace Database\Seeders;

use App\Models\Dapil;
use App\Models\District;
use Illuminate\Database\Seeder;

/**
 * Dapil DPRD Kabupaten Sukabumi (Pemilu 2024: 6 dapil, 47 kecamatan).
 * Sumber: penetapan KPU (PKPU 6/2023 & Kepkab KPU Sukabumi), dimuat juga oleh media lokal
 * (Sukabumi Update, Sukabumiku). Relasi dapat disesuaikan admin di menu Pengaturan.
 */
class RegionSeeder extends Seeder
{
    public const MAP = [
        1 => ['Palabuhanratu', 'Simpenan', 'Cikakak', 'Bantargadung', 'Cisolok', 'Warungkiara'],
        2 => ['Parungkuda', 'Bojonggenteng', 'Parakansalak', 'Cicurug', 'Cidahu', 'Kalapanunggal', 'Kabandungan', 'Ciambar'],
        3 => ['Cikidang', 'Cikembar', 'Cibadak', 'Nagrak', 'Cicantayan', 'Caringin'],
        4 => ['Gunungguruh', 'Cisaat', 'Kadudampit', 'Sukabumi', 'Sukaraja', 'Kebonpedes', 'Cireunghas', 'Sukalarang', 'Gegerbitung'],
        5 => ['Lengkong', 'Jampangtengah', 'Pabuaran', 'Purabaya', 'Nyalindung', 'Sagaranten', 'Curugkembar', 'Cidolog', 'Cidadap'],
        6 => ['Waluran', 'Jampangkulon', 'Ciemas', 'Kalibunder', 'Surade', 'Cibitung', 'Ciracap', 'Tegalbuleud', 'Cimanggu'],
    ];

    public function run(): void
    {
        foreach (self::MAP as $no => $districts) {
            $dapil = Dapil::updateOrCreate(['regency' => 'Kabupaten Sukabumi', 'number' => $no], ['name' => 'Dapil ' . $no]);
            foreach ($districts as $name) {
                District::updateOrCreate(['regency' => 'Kabupaten Sukabumi', 'name' => $name], ['dapil_id' => $dapil->id]);
            }
        }
    }
}
