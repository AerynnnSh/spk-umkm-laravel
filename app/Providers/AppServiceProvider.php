<?php

namespace App\Providers;

use App\View\Composers\HeroComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan service / view composer aplikasi.
     */
    public function boot(): void
    {
        // Hero + "Catatan bobot" tampil di semua page (seperti Space),
        // jadi datanya dibagikan ke layout dari satu tempat.
        View::composer('layouts.app', HeroComposer::class);
    }
}
