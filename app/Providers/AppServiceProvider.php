<?php
namespace App\Providers;
use App\Models\User;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceHttps();
        }

        Gate::define('fms.view', fn(User $user) => $user->hasRole('admin','fuel_officer','management'));
        Gate::define('fms.master', fn(User $user) => $user->hasRole('admin','fuel_officer'));
        Gate::define('fms.post', fn(User $user) => $user->hasRole('admin','fuel_officer'));
        Gate::define('fms.audit', fn(User $user) => $user->hasRole('admin','management'));
        Gate::define('fms.admin', fn(User $user) => $user->hasRole('admin'));
        Livewire::addPersistentMiddleware([EnsureActiveUser::class]);
    }
}
