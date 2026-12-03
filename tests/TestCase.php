<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Aplikasi memakai satu guard per peran (admin/owner/stokis/pac).
     * Di tes, actingAs() otomatis memakai guard sesuai role akun.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $guard = $guard ?: ($user->role?->name ?? null);
        // Antar-tes, hanya satu peran yang "login" pada satu waktu (mensimulasikan sesi terpisah per peran)
        foreach (['admin', 'owner', 'stokis', 'pac'] as $g) {
            if ($g !== $guard) {
                $this->app['auth']->guard($g)->forgetUser();
            }
        }
        return parent::actingAs($user, $guard);
    }
}
