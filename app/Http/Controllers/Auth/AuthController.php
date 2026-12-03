<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\User;
use App\Services\RegistrationService;
use App\Support\Audit;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Empat halaman login terpisah (admin, owner, stokis, pac) + registrasi PAC & stokis.
 * Pembeli umum tidak memerlukan akun.
 */
class AuthController extends Controller
{
    public const ROLES = ['admin', 'owner', 'stokis', 'pac'];

    public function __construct(protected RegistrationService $reg)
    {
    }

    public function show(string $role)
    {
        abort_unless(in_array($role, self::ROLES, true), 404);
        if (Auth::guard($role)->check()) {
            return redirect(Auth::guard($role)->user()->homeRoute());
        }
        return view('auth.login', ['role' => $role]);
    }

    public function login(Request $request, string $role)
    {
        abort_unless(in_array($role, self::ROLES, true), 404);
        $data = $request->validate([
            'login'    => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ]);
        $id = strtolower(trim($data['login']));
        $user = User::with('role')->where('email', $id)->orWhere('username', $id)->first();

        $passwordOk = $user && Hash::check($data['password'], $user->password) && $user->hasRole($role);
        if (!$passwordOk) {
            Audit::record('LOGIN_FAILED', "Gagal login {$role}: {$id}");
            return back()->withInput($request->only('login'))
                ->with('error', 'Akun atau password salah, atau akun tidak memiliki akses ke halaman ini.');
        }
        if (!$user->is_active) {
            $msg = $role === 'stokis'
                ? 'Akun stokis Anda belum diverifikasi admin DPC. Mohon tunggu konfirmasi.'
                : 'Akun Anda dinonaktifkan. Hubungi admin.';
            return back()->withInput($request->only('login'))->with('error', $msg);
        }

        Auth::guard($role)->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::record('LOGIN', "{$user->name} login sebagai {$role}", 'user', $user->id);

        return redirect($this->intendedFor($request, $role) ?? $user->homeRoute());
    }

    /** Keluar HANYA dari peran ini; sesi peran lain di browser yang sama tetap aktif. */
    public function logout(Request $request, string $role)
    {
        abort_unless(in_array($role, self::ROLES, true), 404);
        $guard = Auth::guard($role);
        if ($guard->check()) {
            Audit::record('LOGOUT', $guard->user()->name . ' logout', 'user', $guard->id());
        }
        $guard->logout();
        $request->session()->forget('intended.' . $role);
        $request->session()->regenerateToken();
        return redirect(route($role . '.login'))->with('success', 'Anda telah keluar.');
    }

    /** Tujuan setelah login: hanya jika masih berada di area peran yang sama (anti redirect silang). */
    protected function intendedFor(Request $request, string $role): ?string
    {
        $to = $request->session()->pull('intended.' . $role);
        if (!$to || parse_url($to, PHP_URL_HOST) !== $request->getHost()) {
            return null;
        }
        $first = explode('/', trim((string) parse_url($to, PHP_URL_PATH), '/'))[0] ?? '';
        $staff = ['admin', 'owner', 'stokis'];
        $ok = $role === 'pac' ? !in_array($first, $staff, true) : $first === $role;
        return $ok ? $to : null;
    }

    // ---------------- Registrasi PAC ----------------
    public function showPacRegister()
    {
        if (Auth::guard('pac')->check()) {
            return redirect()->route('pac.dashboard');
        }
        return view('auth.register-pac', ['districts' => District::with('dapil')->orderBy('name')->get()]);
    }

    public function registerPac(Request $request)
    {
        $request->merge(['phone' => preg_replace('/[\s\-]+/', '', (string) $request->input('phone'))]);
        $d = $request->validate([
            'pac_name'         => ['required', 'string', 'min:3', 'max:120'],
            'coordinator_name' => ['required', 'string', 'min:3', 'max:120'],
            'phone'            => ['required', 'regex:' . Fmt::PHONE_REGEX],
            'district_id'      => ['required', Rule::exists('districts', 'id')],
            'address'          => ['required', 'string', 'min:10', 'max:500'],
            'maps_url'         => ['nullable', 'url', 'max:500'],
            'latitude'         => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'        => ['nullable', 'numeric', 'between:-180,180'],
            'email'            => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'username'         => ['nullable', 'alpha_dash', 'min:4', 'max:40', Rule::unique('users', 'username')],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
            'terms'            => ['accepted'],
            'wa_consent'       => ['nullable', 'boolean'],
        ], [
            'phone.regex'    => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'terms.accepted' => 'Anda harus menyetujui ketentuan penggunaan akun.',
            'email.unique'   => 'Email sudah terdaftar.',
        ]);
        $d['wa_consent'] = $request->boolean('wa_consent');

        $user = $this->reg->registerPac($d, $request->ip());
        Auth::guard('pac')->login($user, true);
        $request->session()->regenerate();
        Audit::record('REGISTER_PAC', "PAC baru terdaftar: {$d['pac_name']}", 'user', $user->id);
        return redirect($this->intendedFor($request, 'pac') ?? route('pac.dashboard'))->with('success', 'Registrasi berhasil. Selamat datang, ' . $user->name . '!');
    }

    // ---------------- Registrasi Stokis ----------------
    public function showStokisRegister()
    {
        if (Auth::guard('stokis')->check()) {
            return redirect()->route('stokis.dashboard');
        }
        return view('auth.register-stokis', ['districts' => District::with('dapil')->orderBy('name')->get()]);
    }

    public function registerStokis(Request $request)
    {
        $rawPhone = preg_replace('/[\s\-]+/', '', (string) $request->input('phone'));
        $normalizedPhone = Fmt::normalizePhone($rawPhone);
        $request->merge([
            'phone'    => $normalizedPhone !== '' ? $normalizedPhone : $rawPhone,
            'username' => filled($request->input('username')) ? strtolower(trim((string) $request->input('username'))) : null,
            'email'    => strtolower(trim((string) $request->input('email'))),
        ]);

        $d = $request->validate([
            'stokis_name'    => ['required', 'string', 'min:3', 'max:120'],
            'warehouse_name' => ['required', 'string', 'min:3', 'max:120'],
            'phone'          => ['required', 'regex:' . Fmt::PHONE_REGEX],
            'district_id'    => ['required', Rule::exists('districts', 'id')],
            'address'        => ['required', 'string', 'min:10', 'max:500'],
            'maps_url'       => ['nullable', 'url', 'max:500'],
            'latitude'       => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'      => ['nullable', 'numeric', 'between:-180,180'],
            'email'          => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'username'       => ['nullable', 'alpha_dash', 'min:4', 'max:40', Rule::unique('users', 'username')],
            'password'       => ['required', 'string', 'min:8', 'confirmed'],
            'terms'          => ['accepted'],
        ], [
            'stokis_name.required'    => 'Nama stokis wajib diisi.',
            'warehouse_name.required' => 'Nama gudang wajib diisi.',
            'phone.regex'             => 'Format nomor telepon tidak valid (contoh: 081234567890).',
            'district_id.required'    => 'Kecamatan wajib dipilih.',
            'district_id.exists'      => 'Kecamatan yang dipilih tidak valid.',
            'address.required'        => 'Alamat lengkap gudang wajib diisi.',
            'address.min'             => 'Alamat lengkap gudang minimal 10 karakter.',
            'email.required'          => 'Email wajib diisi.',
            'email.email'             => 'Format email tidak valid.',
            'email.unique'            => 'Email sudah terdaftar.',
            'username.alpha_dash'     => 'Username hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'username.min'            => 'Username minimal 4 karakter.',
            'username.unique'         => 'Username sudah digunakan.',
            'password.required'       => 'Password wajib diisi.',
            'password.min'            => 'Password minimal 8 karakter.',
            'password.confirmed'      => 'Konfirmasi password tidak cocok.',
            'terms.accepted'          => 'Anda harus menyetujui ketentuan pengelolaan gudang.',
        ]);

        try {
            $user = $this->reg->registerStokis($d);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'Pendaftaran stokis gagal diproses: ' . $e->getMessage());
        }

        Audit::record('REGISTER_STOKIS', "Stokis baru mendaftar: {$d['stokis_name']} (menunggu verifikasi)", 'user', $user->id);
        return redirect()->route('stokis.login')->with('success', 'Pendaftaran terkirim. Akun akan aktif setelah diverifikasi admin DPC.');
    }

    /** Dapil otomatis berdasarkan kecamatan (AJAX). */
    public function dapil(Request $request)
    {
        $dapil = RegistrationService::dapilFor((int) $request->query('district_id'));
        return response()->json(['dapil' => $dapil?->name, 'dapil_id' => $dapil?->id]);
    }
}