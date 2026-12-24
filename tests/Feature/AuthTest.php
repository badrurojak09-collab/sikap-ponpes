<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_halaman_login_tampil(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke akun Anda');
    }

    public function test_pengguna_bisa_login_dengan_email_dan_sandi(): void
    {
        $admin = $this->pengguna(User::ROLE_ADMIN, ['email' => 'admin@uji.test']);

        $this->post('/login', ['email' => 'admin@uji.test', 'password' => 'Ponpes123!'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_gagal_dengan_sandi_salah(): void
    {
        $this->pengguna(User::ROLE_ADMIN, ['email' => 'admin@uji.test']);

        $this->from('/login')
            ->post('/login', ['email' => 'admin@uji.test', 'password' => 'salah-sekali'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->pengguna(User::ROLE_USTAZ, ['email' => 'nonaktif@uji.test', 'aktif' => false]);

        $this->post('/login', ['email' => 'nonaktif@uji.test', 'password' => 'Ponpes123!'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_pengguna_bisa_logout(): void
    {
        $admin = $this->pengguna(User::ROLE_ADMIN);

        $this->actingAs($admin)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
