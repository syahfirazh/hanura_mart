<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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
        if (request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        // @rp($angka) => "Rp 1.250.000"
        Blade::directive('rp', fn ($expr) => "<?php echo \\App\\Support\\Fmt::rp({$expr}); ?>");

        // Kategori untuk footer & navbar
        View::composer(['partials.footer', 'partials.shop-nav'], function ($view) {
            try {
                $view->with('navCategories', Category::orderBy('name')->get());
            } catch (\Throwable $e) {
                $view->with('navCategories', collect());
            }
        });
    }
}