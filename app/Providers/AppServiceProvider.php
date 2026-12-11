<?php

namespace App\Providers;

use Illuminate\Database\Migrations\Migrator;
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
    public function boot(Migrator $migrator): void
    {
        $migrationPaths = glob(app_path('*/IO/Databases/Migrations')) ?: [];
        $notificationMigrations = app_path('Notifications/IO/Databases/migrations');

        if (is_dir($notificationMigrations)) {
            $migrationPaths[] = $notificationMigrations;
        }

        foreach ($migrationPaths as $migrationPath) {
            $migrator->path($migrationPath);
        }
    }
}
