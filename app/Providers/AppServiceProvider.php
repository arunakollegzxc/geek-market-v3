<?php

namespace App\Providers;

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
        \Illuminate\Support\Facades\Gate::define('access-admin', fn ($user) => $user->role === \App\Enums\Role::Moderator);
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(! $this->app->isProduction());
        \Illuminate\Pagination\Paginator::defaultView('components.pagination');
        \Illuminate\Support\Facades\Blade::directive('localDate', fn ($expression) => "<?php echo ($expression)?->copy()->timezone('Asia/Almaty')->format('d.m.Y H:i') ?? '—'; ?>");
        \Illuminate\Support\Facades\View::composer('layouts.admin', function ($view) {
            $view->with('moderationCount', \App\Models\Advert::where('status', \App\Enums\AdvertStatus::Moderation)->count());
        });
    }
}
