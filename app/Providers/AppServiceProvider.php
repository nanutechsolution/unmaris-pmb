<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Fallback autoloader untuk namespace App\\. Sebagian server produksi
        // memakai Composer classmap authoritative sehingga class baru di app/
        // tidak ditemukan sampai autoloader di-generate ulang.
        spl_autoload_register(function (string $class): void {
            $prefix = 'App\\';

            if (! str_starts_with($class, $prefix)) {
                return;
            }

            $relative = str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            $path = $this->app->path($relative);

            if (is_file($path)) {
                require_once $path;
            }
        });
    }

    public function boot(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }

        Event::listen(Login::class, function (Login $event) {
            $event->user->forceFill(['last_login_at' => now()])->save();

            $roles = $event->user->roles()->pluck('name');

            if ($roles->count() === 1 && app()->bound('session')) {
                session(['active_role' => $roles->first()]);
            }

            Audit::log(
                'auth.login',
                'Pengguna masuk ke sistem.',
                ['roles' => $roles->all()],
                $event->user,
            );
        });

        Event::listen(Logout::class, function (Logout $event) {
            Audit::log('auth.logout', 'Pengguna keluar dari sistem.', [], $event->user);
        });

        Event::listen(Failed::class, function (Failed $event) {
            Audit::log(
                'auth.login_failed',
                'Percobaan masuk gagal.',
                [
                    'email' => $event->credentials['email'] ?? null,
                    'guard' => $event->guard,
                ],
                $event->user,
            );
        });
    }
}
