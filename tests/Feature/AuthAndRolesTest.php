<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_public_pages_open(): void
    {
        foreach (['/', '/katalog', '/riwayat', '/pac/login', '/admin/login', '/owner/login', '/stokis/login', '/pac/daftar', '/stokis/daftar'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertSee('GPH')->assertSee('GPN');
    }

    public function test_pac_can_register_and_login(): void
    {
        $district = \App\Models\District::where('name', 'Cibadak')->first();
        $res = $this->post('/pac/daftar', [
            'pac_name' => 'PAC Uji', 'coordinator_name' => 'Koordinator Uji', 'phone' => '081234567890',
            'district_id' => $district->id, 'address' => 'Jl. Uji Coba No. 1 Cibadak', 'email' => 'uji@pac.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'terms' => '1',
        ]);
        $res->assertRedirect(route('pac.dashboard'));
        $user = User::where('email', 'uji@pac.test')->first();
        $this->assertSame('pac', $user->role->name);
        $this->assertSame($district->dapil_id, $user->pacProfile->dapil_id); // dapil otomatis
        $this->assertNotSame('rahasia123', $user->password);                 // hashed

        $this->post('/pac/logout');
        $this->assertGuest('pac');
        $this->post('/pac/login', ['login' => 'uji@pac.test', 'password' => 'rahasia123'])->assertRedirect(route('pac.dashboard'));
        $this->get('/pac')->assertOk()->assertSee('PAC Uji');
    }

    public function test_pac_registration_validates(): void
    {
        $this->post('/pac/daftar', ['pac_name' => 'x'])->assertSessionHasErrors(['coordinator_name', 'phone', 'district_id', 'email', 'password', 'terms']);
    }

    public function test_stokis_registration_needs_admin_verification(): void
    {
        $district = \App\Models\District::where('name', 'Cikembar')->first();
        $this->post('/stokis/daftar', [
            'stokis_name' => 'Stokis Baru', 'warehouse_name' => 'Gudang Baru', 'phone' => '081298765432', 'district_id' => $district->id,
            'address' => 'Jl. Gudang Baru No. 5 Cikembar', 'email' => 'baru@stokis.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'terms' => '1',
        ])->assertRedirect(route('stokis.login'));
        $u = User::where('email', 'baru@stokis.test')->first();
        $this->assertFalse($u->is_active);
        $this->assertNotNull($u->warehouse);

        $this->post('/stokis/login', ['login' => 'baru@stokis.test', 'password' => 'rahasia123'])->assertSessionHas('error');
        $this->assertGuest('stokis');

        $this->actingAs($this->u('admin@hanura.test'))->post(route('admin.stokis.verify', $u))->assertRedirect();
        $this->assertTrue($u->fresh()->is_active);
        $this->post('/stokis/login', ['login' => 'baru@stokis.test', 'password' => 'rahasia123'])->assertRedirect(route('stokis.dashboard'));
    }

    public function test_each_role_logs_into_its_own_dashboard_only(): void
    {
        $this->post('/admin/login', ['login' => 'admin@hanura.test', 'password' => UserSeederPassword::P])->assertRedirect(route('admin.dashboard'));
        $this->post('/owner/login', ['login' => 'owner@hanura.test', 'password' => UserSeederPassword::P])->assertRedirect(route('owner.dashboard'));
        // akun admin tidak bisa masuk lewat pintu login PAC / owner
        $this->post('/pac/login', ['login' => 'admin@hanura.test', 'password' => UserSeederPassword::P])->assertSessionHas('error');
        $this->assertGuest('pac');
        $this->post('/stokis/login', ['login' => 'owner@hanura.test', 'password' => UserSeederPassword::P])->assertSessionHas('error');
        $this->assertGuest('stokis');
    }

    public function test_cross_role_access_is_blocked(): void
    {
        // sesi satu peran TIDAK dikenali di area peran lain -> diarahkan ke login peran tsb
        $this->actingAs($this->u('pac@hanura.test'))->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/owner')->assertRedirect(route('owner.login'));
        $this->actingAs($this->u('stokis@hanura.test'))->get('/admin/produk')->assertRedirect(route('admin.login'));
        $this->get('/pac')->assertRedirect(route('pac.login'));
        $this->actingAs($this->u('admin@hanura.test'))->get('/owner')->assertRedirect(route('owner.login'));
        $this->get('/stokis')->assertRedirect(route('stokis.login'));
        $this->actingAs($this->u('owner@hanura.test'))->get('/admin')->assertRedirect(route('admin.login'));
        $this->post('/admin/produk', [])->assertRedirect(route('admin.login'));
    }

    public function test_wrong_role_on_a_guard_is_forbidden(): void
    {
        // pertahanan berlapis: seandainya akun peran lain tersangkut di guard area ini -> 403
        $this->actingAs($this->u('pac@hanura.test'), 'admin')->get('/admin')->assertForbidden();
        $this->actingAs($this->u('admin@hanura.test'), 'owner')->get('/owner')->assertForbidden();
    }

    public function test_multiple_roles_stay_logged_in_together_and_survive_refresh(): void
    {
        $pw = UserSeederPassword::P;
        $this->post('/admin/login', ['login' => 'admin@hanura.test', 'password' => $pw]);
        $this->post('/owner/login', ['login' => 'owner@hanura.test', 'password' => $pw]);
        $this->post('/stokis/login', ['login' => 'stokis@hanura.test', 'password' => $pw]);
        $this->post('/pac/login', ['login' => 'pac@hanura.test', 'password' => $pw]);
        // login peran lain TIDAK menimpa peran sebelumnya
        foreach (['/admin', '/owner', '/stokis', '/pac'] as $url) {
            $this->get($url)->assertOk();
            $this->get($url)->assertOk();   // "refresh" tetap masuk
        }
        $this->post('/owner/logout')->assertRedirect(route('owner.login'));
        $this->get('/owner')->assertRedirect(route('owner.login'));
        $this->get('/admin')->assertOk();
        $this->get('/stokis')->assertOk();
        $this->get('/pac')->assertOk();
    }

    public function test_public_site_does_not_recognise_staff_and_hides_internal_links(): void
    {
        $pw = UserSeederPassword::P;
        $this->post('/owner/login', ['login' => 'owner@hanura.test', 'password' => $pw]);
        $this->post('/admin/login', ['login' => 'admin@hanura.test', 'password' => $pw]);
        $home = $this->get('/')->assertOk();
        $home->assertDontSee('Panel Owner')->assertDontSee('Panel Admin')->assertDontSee('Dashboard PAC');
        // akses internal ada di HTML tetapi disembunyikan (opacity-0) sampai kursor diarahkan
        $home->assertSee('internalZone', false)->assertSee('opacity-0', false);
        // pembeli publik tidak bisa menembus panel
        $this->flushSession();
        $this->app['auth']->forgetGuards();   // di browser setiap permintaan baru; di tes guard tersimpan di memori
        $this->get('/owner')->assertRedirect(route('owner.login'));
        $this->get('/admin/program')->assertRedirect(route('admin.login'));
    }

    public function test_already_logged_in_user_is_sent_to_own_dashboard_from_login_page(): void
    {
        $this->actingAs($this->u('admin@hanura.test'))->get('/admin/login')->assertRedirect(route('admin.dashboard'));
        $this->get('/owner/login')->assertOk();   // admin tidak login di area owner
    }

    public function test_intended_url_is_kept_per_role(): void
    {
        $pw = UserSeederPassword::P;
        $this->get('/admin/produk')->assertRedirect(route('admin.login'));
        $this->get('/pac/transaksi')->assertRedirect(route('pac.login'));
        // login PAC tidak boleh terlempar ke URL admin yang tersimpan
        $this->post('/pac/login', ['login' => 'pac@hanura.test', 'password' => $pw])->assertRedirect(url('/pac/transaksi'));
        $this->post('/admin/login', ['login' => 'admin@hanura.test', 'password' => $pw])->assertRedirect(url('/admin/produk'));
    }

    public function test_inactive_account_is_logged_out(): void
    {
        $admin = $this->u('admin@hanura.test');
        $this->actingAs($admin)->get('/admin')->assertOk();
        $admin->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_guest_is_redirected_to_role_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/owner')->assertRedirect(route('owner.login'));
        $this->get('/stokis')->assertRedirect(route('stokis.login'));
        $this->get('/pac')->assertRedirect(route('pac.login'));
        $this->get('/borongan')->assertRedirect(route('pac.login'));
    }
}

final class UserSeederPassword
{
    public const P = \Database\Seeders\UserSeeder::PASSWORD;
}
