<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Riwayat pembelian tanpa login & tanpa OTP:
 * Cocokkan Nama + NIK -> langsung tampilkan riwayat pembelian.
 */
class HistoryController extends Controller
{
    public function form()
    {
        return view('shop.history-form');
    }

    public function search(Request $request)
    {
        $request->merge(['nik' => preg_replace('/\s+/', '', (string) $request->input('nik'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'nik'  => ['required', 'regex:/^[0-9]{16}$/'],
        ], ['nik.regex' => 'NIK harus terdiri dari 16 digit angka.']);

        $customer = Customer::where('nik_hash', Customer::hashNik($data['nik']))->first();
        $norm = fn ($s) => mb_strtolower(preg_replace('/\s+/', ' ', trim($s)));

        if (!$customer || $norm($customer->name) !== $norm($data['name'])) {
            return back()->withInput($request->only('name'))
                ->with('error', 'Data tidak ditemukan. Pastikan nama dan NIK sama persis dengan yang dipakai saat berbelanja.');
        }

        session([
            'history_verified'    => $customer->id,
            'history_verified_at' => now()->timestamp,
        ]);
        session()->forget(['history_pending', 'history_demo_code']);

        return redirect()->route('history.result');
    }

    public function result()
    {
        $id = session('history_verified');
        $ts = (int) session('history_verified_at', 0);
        if (!$id || now()->timestamp - $ts > 1800) {
            session()->forget(['history_verified', 'history_verified_at']);
            return redirect()->route('history.form')->with('error', 'Sesi riwayat berakhir. Silakan masukkan nama dan NIK kembali.');
        }

        $customer = Customer::findOrFail($id);
        $orders = Order::with(['items', 'invoice'])
            ->where('customer_id', $customer->id)
            ->where('channel', 'online')
            ->latest('id')
            ->get();

        return view('shop.history-result', compact('customer', 'orders'));
    }

    public function logout()
    {
        session()->forget(['history_verified', 'history_verified_at', 'history_pending', 'history_demo_code']);
        return redirect()->route('history.form')->with('success', 'Riwayat ditutup.');
    }
}