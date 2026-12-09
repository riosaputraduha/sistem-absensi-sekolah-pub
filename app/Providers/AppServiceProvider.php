<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         * Laravel 13 merender paginasi dengan markup Tailwind secara bawaan.
         * Aplikasi ini memakai Bootstrap 5 dan tidak memuat Tailwind sama sekali,
         * sehingga kelas seperti `flex`, `hidden`, dan `sm:hidden` tidak berefek:
         * blok mobile dan desktop muncul bersamaan dan tombolnya berdesakan tanpa
         * jarak. Satu baris ini membuat SETIAP halaman berpaginasi (admin maupun
         * kepala sekolah) memakai markup Bootstrap yang sudah dimuat aplikasi.
         */
        Paginator::useBootstrapFive();
    }
}
