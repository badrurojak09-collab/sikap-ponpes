<?php

namespace App\Providers;

use App\Models\SuratPeringatan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('kelola-master', fn (User $user) => $user->isAdmin());
        Gate::define('kelola-pengguna', fn (User $user) => $user->isAdmin());
        Gate::define('lihat-audit', fn (User $user) => $user->isAdmin());
        Gate::define('lihat-analitik', fn (User $user) => in_array($user->role, [
            User::ROLE_ADMIN, User::ROLE_KEAMANAN, User::ROLE_PENGASUH, User::ROLE_PEMILIK,
        ], true));
        Gate::define('kelola-sanksi', fn (User $user) => $user->isAdmin() || $user->isKeamanan());

        // Badge antrean approval pada sidebar.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with('antreanKeamanan', $user?->isKeamanan()
                ? SuratPeringatan::where('status', 'menunggu_keamanan')->count()
                : 0);

            $view->with('antreanPengasuh', $user?->isPengasuh()
                ? SuratPeringatan::where('status', 'menunggu_pengasuh')->count()
                : 0);
        });
    }
}
