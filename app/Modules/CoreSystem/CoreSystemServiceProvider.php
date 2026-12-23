<?php

namespace App\Modules\CoreSystem;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Policies\RolePolicy;
use App\Modules\CoreSystem\Policies\UserPolicy;
use App\Modules\CoreSystem\Services\AccessControlService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Registers CoreSystem routes, policies, gates, rate limiters, and Livewire components.
 */
class CoreSystemServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        $this->registerAuthorizationGates();
        $this->registerRateLimiters();
        $this->registerRoutes();
        $this->registerLivewireComponents();
    }

    private function registerAuthorizationGates(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->is_active || $user->trashed()) {
                return false;
            }

            return null;
        });

        Gate::after(function (User $user, string $ability, ?bool $result): ?bool {
            if ($result !== null) {
                return $result;
            }

            if (str_contains($ability, '.')) {
                return app(AccessControlService::class)->userHasPermission($user, $ability);
            }

            return null;
        });

        // Pre-define permission slugs when database is migrated.
        try {
            if (Schema::hasTable('permissions')) {
                Permission::query()->pluck('slug')->each(function (string $slug): void {
                    Gate::define($slug, fn (User $user): bool => app(AccessControlService::class)
                        ->userHasPermission($user, $slug));
                });
            }
        } catch (Throwable) {
            // Skip during pre-migration Composer/Artisan bootstrap.
        }
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $login = strtolower(trim((string) $request->input('login', '')));

            return Limit::perMinutes(15, 5)->by($login.'|'.$request->ip());
        });

        RateLimiter::for('mfa', function (Request $request): Limit {
            return Limit::perMinutes(15, 5)->by('mfa:'.$request->session()->get('mfa_pending_user_id', 'guest').'|'.$request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            return Limit::perMinutes(15, 5)->by('reset:'.$request->ip());
        });
    }

    private function registerRoutes(): void
    {
        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }
    }

    private function registerLivewireComponents(): void
    {
        if (class_exists(\Livewire\Livewire::class)) {
            if (class_exists(\App\Modules\CoreSystem\Livewire\UserDirectory::class)) {
                \Livewire\Livewire::component('core-system.user-directory', \App\Modules\CoreSystem\Livewire\UserDirectory::class);
            }
            if (class_exists(\App\Modules\CoreSystem\Livewire\RoleTable::class)) {
                \Livewire\Livewire::component('core-system.role-table', \App\Modules\CoreSystem\Livewire\RoleTable::class);
            }
        }
    }
}
