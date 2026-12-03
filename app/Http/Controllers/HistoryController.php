<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Services\OtpService;
use Illuminate\Http\Request;

/**
 * Riwayat pembelian tanpa login: Nama + NIK (pencocokan awal) -> OTP ke nomor telepon -> hasil.
 */
class HistoryController extends Controller
{
    public function __construct(protected OtpService $otp)
    {
    }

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
        // Pesan generik: tidak membocorkan apakah NIK terdaftar
        if (!$customer || $norm($customer->name) !== $norm($data['name'])) {
            return back()->withInput($request->only('name'))
                ->with('error', 'Data tidak ditemukan. Pastikan nama dan NIK sama persis dengan yang dipakai saat berbelanja.');
        }
        try {
            $res = $this->otp->issue($customer);
        } catch (\DomainException $e) {
            return back()->withInput($request->only('name'))->with('error', $e->getMessage());
        }
        session(['history_pending' => $customer->id, 'history_verified' => null, 'history_demo_code' => $res['demo_code']]);
        return redirect()->route('history.verify');
    }

    public function verifyForm()
    {
        $c = Customer::find(session('history_pending'));
        if (!$c) {
            return redirect()->route('history.form');
        }
        return view('shop.history-verify', ['phone' => $c->phone_masked, 'demo' => session('history_demo_code')]);
    }

    public function verify(Request $request)
    {
        $c = Customer::find(session('history_pending'));
        if (!$c) {
            return redirect()->route('history.form');
        }
        $data = $request->validate(['code' => ['required', 'digits:6']], ['code.digits' => 'Kode OTP terdiri dari 6 angka.']);
        if (!$this->otp->verify($c, $data['code'])) {
            return back()->with('error', 'Kode salah, kedaluwarsa, atau percobaan habis. Minta kode baru bila perlu.');
        }
        session(['history_verified' => $c->id, 'history_verified_at' => now()->timestamp, 'history_pending' => null, 'history_demo_code' => null]);
        return redirect()->route('history.result');
    }

    public function resend()
    {
        $c = Customer::find(session('history_pending'));
        if (!$c) {
            return redirect()->route('history.form');
        }
        try {
            $res = $this->otp->issue($c);
            session(['history_demo_code' => $res['demo_code']]);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Kode baru dikirim.');
    }

    public function result()
    {
        $id = session('history_verified');
        $ts = (int) session('history_verified_at', 0);
        if (!$id || now()->timestamp - $ts > 1800) {
            session()->forget(['history_verified', 'history_verified_at']);
            return redirect()->route('history.form')->with('error', 'Sesi verifikasi berakhir. Silakan verifikasi ulang.');
        }
        $customer = Customer::findOrFail($id);
        $orders = Order::with(['items', 'invoice'])->where('customer_id', $customer->id)->where('channel', 'online')->latest('id')->get();
        return view('shop.history-result', compact('customer', 'orders'));
    }

    public function logout()
    {
        session()->forget(['history_verified', 'history_verified_at', 'history_pending']);
        return redirect()->route('history.form')->with('success', 'Riwayat ditutup.');
    }
}
