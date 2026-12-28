<?php

namespace App\Providers;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Aset mengikuti origin yang sedang dibuka, termasuk tunnel HTTPS ngrok.
        Vite::createAssetPathsUsing(fn (string $path): string => '/'.ltrim($path, '/'));

        // Lazy loading (N+1) dan atribut salah ketik langsung gagal saat development.
        Model::shouldBeStrict(! $this->app->isProduction());

        Paginator::defaultView('pagination');

        Blade::directive('rupiah', fn (string $expression): string => '<?php echo e(\\'.Rupiah::class."::format({$expression})); ?>");
    }
}
