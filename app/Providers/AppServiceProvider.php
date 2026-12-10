<?php

namespace App\Providers;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Models\Advert;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Gate::define('access-admin', fn ($user) => $user->role === Role::Moderator);
        Model::preventLazyLoading(! $this->app->isProduction());
        Paginator::defaultView('components.pagination');
        Blade::directive('localDate', fn ($expression) => "<?php echo ($expression)?->copy()->timezone('Asia/Almaty')->format('d.m.Y H:i') ?? '—'; ?>");
        View::composer('layouts.admin', function ($view) {
            $view->with('moderationCount', Advert::where('status', AdvertStatus::Moderation)->count());
        });
    }
}
