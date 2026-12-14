<?php

namespace App\Providers;

use App\Data\UserLogData;
use App\Models\DisposisiPenugasan;
use App\Models\Komentar;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Observers\DisposisiPenugasanObserver;
use App\Observers\LaporanKerusakanObserver;
use App\Policies\KomentarLaporanPolicy;
use App\Policies\KomentarPolicy;
use App\Policies\LaporanPolicy;
use App\Policies\NotifikasiPolicy;
use App\Policies\UmpanBalikPolicy;
use App\Services\UserLogService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('local', 'testing') && class_exists(\Laravel\Dusk\DuskServiceProvider::class)) {
            $this->app->register(\Laravel\Dusk\DuskServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(
            LaporanKerusakan::class,
            LaporanPolicy::class
        );

        Gate::policy(
            Notifikasi::class,
            NotifikasiPolicy::class
        );

        Gate::policy(
            Komentar::class,
            KomentarPolicy::class
        );

        Gate::define('view-komentar', [KomentarLaporanPolicy::class, 'viewKomentar']);
        Gate::define('create-komentar', [KomentarLaporanPolicy::class, 'createKomentar']);

        Gate::define('view-penilaian', [UmpanBalikPolicy::class, 'viewPenilaian']);
        Gate::define('create-penilaian', [UmpanBalikPolicy::class, 'createPenilaian']);

        LaporanKerusakan::observe(LaporanKerusakanObserver::class);
        DisposisiPenugasan::observe(DisposisiPenugasanObserver::class);

        // AC 6.3: Catat event login berhasil
        Event::listen(function (Login $event) {
            /** @var User $user */
            $user = $event->user;
            if ($user instanceof User) {
                app(UserLogService::class)->log(UserLogData::from([
                    'action' => 'login_success',
                    'targetUserId' => $user->id,
                    'newValue' => ['email' => $user->email, 'role' => $user->role],
                    'actorId' => $user->id,
                ]));
            }
        });

        // AC 6.3 & 6.6: Catat event login gagal (tanpa menyimpan password/hash)
        Event::listen(function (Failed $event) {
            $user = $event->user;
            $email = $event->credentials['email'] ?? null;
            app(UserLogService::class)->log(UserLogData::from([
                'action' => 'login_failed',
                'targetUserId' => ($user instanceof User && User::where('id', $user->id)->exists()) ? $user->id : null,
                'newValue' => ['email' => $email],
                'actorId' => null,
            ]));
        });
    }
}
