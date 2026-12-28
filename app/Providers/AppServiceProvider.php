<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('super-admin', fn (User $user) => $user->is_super_admin);

        // Link reset dibuka dari email, jadi alamatnya terbukti milik pengguna
        Event::listen(PasswordReset::class, function (PasswordReset $event) {
            if (! $event->user->hasVerifiedEmail()) {
                $event->user->markEmailAsVerified();
            }
        });
    }
}
