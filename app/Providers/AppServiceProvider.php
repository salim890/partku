<?php

namespace App\Providers;

use App\Database\SupabasePostgresConnection;
use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new SupabasePostgresConnection($connection, $database, $prefix, $config);
        });
    }

    /**
     * Bootstrap any application services.
     */
       public function boot(): void
    {
        // Paksa semua link (gambar, form, dll) jadi HTTPS di server production
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}