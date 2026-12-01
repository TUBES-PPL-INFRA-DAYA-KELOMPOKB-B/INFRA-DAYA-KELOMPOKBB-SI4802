<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;

abstract class DuskTestCase extends BaseTestCase
{
    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            $connection = @fsockopen('127.0.0.1', 9515);
            if (is_resource($connection)) {
                fclose($connection);

                return;
            }

            static::startChromeDriver(['--port=9515']);
        }
    }

    public static function stopChromeDriver(): void
    {
        // Jangan matikan ChromeDriver antar test class agar koneksi port 9515 di Windows selalu stabil
    }

    protected function setUp(): void
    {
        parent::setUp();

        Browser::$supportsRemoteLogs = [];

        if (! Browser::hasMacro('visualLogin')) {
            Browser::macro('visualLogin', function ($user, string $password = 'password') {
                /** @var Browser $this */
                return $this->visit('/login')
                    ->pause(600)
                    ->typeSlowly('email', is_string($user) ? $user : $user->email, 100)
                    ->pause(400)
                    ->typeSlowly('password', $password, 100)
                    ->pause(500)
                    ->click('button[type="submit"]')
                    ->pause(1200);
            });
        }
    }

    /**
     * Override runDatabaseMigrations dari trait DatabaseMigrations.
     * Kita TIDAK mendaftarkan migrate:rollback di akhir test agar seluruh tabel
     * (termasuk sessions, users, kecamatan, kelurahan) tidak terhapus saat test selesai,
     * sehingga aplikasi web di http://127.0.0.1:8000 tidak mengalami error "Table sessions doesn't exist".
     */
    public function runDatabaseMigrations()
    {
        try {
            if (\App\Models\Kecamatan::count() < 30) {
                $this->artisan('migrate');
                $this->seed(\Database\Seeders\DatabaseSeeder::class);
            }
        } catch (\Throwable $e) {
            $this->artisan('migrate');
            $this->seed(\Database\Seeders\DatabaseSeeder::class);
        }
    }

    /**
     * Buat instance browser baru menggunakan VisualBrowser agar seluruh pengetikan,
     * pemilihan dropdown, klik tombol, dan navigasi berjalan perlahan secara otomatis.
     *
     * @param  \Facebook\WebDriver\Remote\RemoteWebDriver  $driver
     * @return \Laravel\Dusk\Browser
     */
    protected function newBrowser($driver)
    {
        return new VisualBrowser($driver);
    }

    /**
     * Pastikan browser selalu tampil dalam mode maximized.
     */
    protected function shouldStartMaximized(): bool
    {
        return true;
    }

    /**
     * Tentukan apakah headless dinonaktifkan.
     * Default: SELALU NONAKTIFKAN HEADLESS (return true) agar browser Chrome selalu terbuka kasat mata.
     */
    protected function hasHeadlessDisabled(): bool
    {
        // Hanya aktifkan headless jika env DUSK_HEADLESS=true secara eksplisit di-set
        if (env('DUSK_HEADLESS', false) === true || (isset($_ENV['DUSK_HEADLESS']) && $_ENV['DUSK_HEADLESS'] === 'true')) {
            return false;
        }

        return true;
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            '--start-maximized',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
            '--no-sandbox',
            '--disable-dev-shm-usage',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        if (file_exists('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
        } elseif (file_exists('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe');
        }

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://127.0.0.1:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    /**
     * Tentukan apakah jendela browser dimulai dalam keadaan layar penuh (maximized).
     */
    protected function shouldStartMaximized(): bool
    {
        return true;
    }

    /**
     * Deteksi apakah mode headless dimatikan (--browse).
     */
    protected function hasHeadlessDisabled(): bool
    {
        return parent::hasHeadlessDisabled()
            || env('DUSK_HEADLESS_DISABLED') === true
            || env('DUSK_HEADLESS_DISABLED') === 'true'
            || env('DUSK_BROWSE') === true
            || env('DUSK_BROWSE') === 'true';
    }

    /**
     * Create a new Browser instance.
     *
     * Saat dijalankan dengan visual browser (--browse) atau variabel DUSK_SLOW_MS terdefinisi,
     * sistem secara otomatis menggunakan SlowBrowser agar setiap ketikan, klik, dan navigasi
     * berjalan dalam mode santai (slow-motion) dan nyaman disimak.
     *
     * @param  \Facebook\WebDriver\Remote\RemoteWebDriver  $driver
     * @return \Laravel\Dusk\Browser
     */
    protected function newBrowser($driver)
    {
        $slowMs = env('DUSK_SLOW_MS');

        if ($this->hasHeadlessDisabled() || $slowMs !== null) {
            SlowBrowser::$slowMotionMs = $slowMs !== null ? (int) $slowMs : 1500;
        } else {
            SlowBrowser::$slowMotionMs = 0;
        }

        return new SlowBrowser($driver);
    }
}
