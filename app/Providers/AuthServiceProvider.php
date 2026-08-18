<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::before(function (User $user) {
            $role = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;

            return $role === UserRole::SUPER_ADMIN->value ? true : null;
        });

        foreach (config('igniteyouth.permissions', []) as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->hasAbility($ability));
        }
    }
}
