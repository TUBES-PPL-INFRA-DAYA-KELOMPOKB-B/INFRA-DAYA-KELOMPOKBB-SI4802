<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationAudit;
use App\Models\DisposisiPenugasan;
use App\Models\KategoriInfrastruktur;
use App\Models\Komentar;
use App\Models\LaporanKerusakan;
use App\Models\Notifikasi;
use App\Models\Upvote;
use App\Models\User;
use App\Observers\DisposisiPenugasanObserver;
use App\Observers\KategoriInfrastrukturObserver;
use App\Observers\LaporanKerusakanObserver;
use App\Observers\UpvoteObserver;
use App\Policies\KomentarLaporanPolicy;
use App\Policies\KomentarPolicy;
use App\Policies\LaporanPolicy;
use App\Policies\NotifikasiPolicy;
use App\Policies\UmpanBalikPolicy;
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
        // PBI-42: Observer pembaruan otomatis skor prioritas saat faktor berubah
        Upvote::observe(UpvoteObserver::class);
        KategoriInfrastruktur::observe(KategoriInfrastrukturObserver::class);

        Event::listen(Login::class, [LogAuthenticationAudit::class, 'handleLogin']);
        Event::listen(Failed::class, [LogAuthenticationAudit::class, 'handleFailed']);
    }
}
