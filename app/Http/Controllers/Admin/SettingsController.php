<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dapil;
use App\Models\District;
use App\Models\AuditLog;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pengaturan: master dapil & kecamatan (relasi dapat diubah), serta log audit. */
class SettingsController extends Controller
{
    public function index()
    {
        return view('admin.settings', [
            'dapils' => Dapil::with('districts')->orderBy('number')->get(),
            'unassigned' => District::whereNull('dapil_id')->orderBy('name')->get(),
            'logs' => AuditLog::with('user')->latest('id')->take(20)->get(),
        ]);
    }

    public function storeDistrict(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('districts', 'name')->where('regency', 'Kabupaten Sukabumi')],
            'dapil_id' => ['nullable', 'exists:dapils,id'],
        ]);
        District::create(['name' => $d['name'], 'dapil_id' => $d['dapil_id'] ?? null, 'regency' => 'Kabupaten Sukabumi']);
        Audit::record('DISTRICT_ADD', "Kecamatan {$d['name']} ditambahkan.");
        return back()->with('success', 'Kecamatan ditambahkan.');
    }

    public function updateDistrict(Request $request, District $district)
    {
        $d = $request->validate(['dapil_id' => ['nullable', 'exists:dapils,id']]);
        $district->update(['dapil_id' => $d['dapil_id'] ?? null]);
        // Selaraskan dapil pada PAC & gudang di kecamatan tersebut
        \App\Models\PacProfile::where('district_id', $district->id)->update(['dapil_id' => $district->dapil_id]);
        \App\Models\Warehouse::where('district_id', $district->id)->update(['dapil_id' => $district->dapil_id]);
        Audit::record('DISTRICT_DAPIL', "Relasi dapil kecamatan {$district->name} diubah.");
        return back()->with('success', 'Relasi dapil diperbarui.');
    }

    public function storeDapil(Request $request)
    {
        $d = $request->validate(['number' => ['required', 'integer', 'min:1', 'max:99'], 'seats' => ['nullable', 'integer', 'min:1', 'max:100']]);
        if (Dapil::where('regency', 'Kabupaten Sukabumi')->where('number', $d['number'])->exists()) {
            return back()->with('error', 'Nomor dapil sudah ada.');
        }
        Dapil::create(['regency' => 'Kabupaten Sukabumi', 'number' => $d['number'], 'name' => 'Dapil ' . $d['number'], 'seats' => $d['seats'] ?? null]);
        return back()->with('success', 'Dapil ditambahkan.');
    }
}
