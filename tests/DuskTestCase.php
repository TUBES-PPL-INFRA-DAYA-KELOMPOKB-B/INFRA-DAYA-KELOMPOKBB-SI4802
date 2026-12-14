<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use Tests\Support\ScenarioMap;
use Tests\Support\SlowBrowser;

abstract class DuskTestCase extends BaseTestCase
{
    protected static ?string $activeScenarioId = null;

    protected static bool $shutdownRegistered = false;

    public function createApplication()
    {
        $prev = set_error_handler(function (int $severity, string $message, string $file, int $line) use (&$prev) {
            if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
                return true;
            }

            return $prev ? $prev($severity, $message, $file, $line) : false;
        });

        try {
            return parent::createApplication();
        } finally {
            restore_error_handler();
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        }
    }
    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            $isAlive = false;
            $connection = @fsockopen('127.0.0.1', 9515, $errno, $errstr, 1);
            if (is_resource($connection)) {
                fclose($connection);
                $ctx = stream_context_create(['http' => ['timeout' => 1]]);
                $status = @file_get_contents('http://127.0.0.1:9515/status', false, $ctx);
                if ($status && (json_decode($status, true)['value']['ready'] ?? false)) {
                    $isAlive = true;
                }
            }

            if (! $isAlive) {
                static::startChromeDriver(['--port=9515']);
                usleep(600000); // 600ms agar ChromeDriver siap melayani request
            }
        }
    }

    public static function stopChromeDriver(): void
    {
        // Pertahankan ChromeDriver antar-class, lalu hentikan saat proses selesai.
        static $scheduled = false;
        if (! $scheduled) {
            $scheduled = true;
            register_shutdown_function(static function () {
                parent::stopChromeDriver();
            });
        }
    }

    #[AfterClass]
    public static function tearDownDuskClass()
    {
        foreach (static::$afterClassCallbacks as $callback) {
            $callback();
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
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

        // Slow-motion interaksi otomatis (menambahkan jeda setiap kali ada aksi)
        if (! Browser::hasMacro('slowMo')) {
            Browser::macro('slowMo', function (int $ms = 1000) {
                /** @var Browser $this */
                return $this->pause($ms);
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

    protected function hasHeadlessDisabled(): bool
    {
        if (in_array('--browse', $_SERVER['argv'] ?? [], true)) {
            return true;
        }

        $default = PHP_OS_FAMILY === 'Darwin' && ! env('CI', false);

        return filter_var(env('DUSK_HEADLESS_DISABLED', $default), FILTER_VALIDATE_BOOLEAN);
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

        $localAppData = getenv('LOCALAPPDATA');
        if (file_exists('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe');
        } elseif (file_exists('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
        } elseif ($localAppData && file_exists($localAppData . '\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary($localAppData . '\\Google\\Chrome\\Application\\chrome.exe');
        }

        $url = $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://127.0.0.1:9515';
        $capabilities = DesiredCapabilities::chrome()->setCapability(
            ChromeOptions::CAPABILITY, $options
        );

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return RemoteWebDriver::create($url, $capabilities);
            } catch (\Throwable $e) {
                if ($attempt === 3) {
                    throw $e;
                }
                try {
                    static::startChromeDriver(['--port=9515']);
                } catch (\Throwable $t) {
                    // ignore jika sudah running
                }
                usleep(1000000); // jeda 1 detik sebelum percobaan berikutnya
            }
        }

        return RemoteWebDriver::create($url, $capabilities);
    }

    /**
     * Create a new Browser instance with Slow Motion support.
     *
     * @param  \Facebook\WebDriver\Remote\RemoteWebDriver  $driver
     * @return \Laravel\Dusk\Browser
     */
    protected function newBrowser($driver)
    {
        $classShort = (new \ReflectionClass($this))->getShortName();
        $methodName = method_exists($this, 'name') ? $this->name() : '';
        $scenario = ScenarioMap::resolve($classShort, $methodName);

        SlowBrowser::setScenarioName($scenario);

        return new SlowBrowser($driver);
    }

    /**
     * Browse with graceful end pause so the user can see the final state.
     *
     * @param  \Closure  $callback
     * @return void
     */
    public function browse(\Closure $callback)
    {
        $classShort = (new \ReflectionClass($this))->getShortName();
        $methodName = method_exists($this, 'name') ? $this->name() : '';
        $scenarioId = ScenarioMap::scenarioId($classShort);
        $scenarioLabel = ScenarioMap::resolve($classShort, $methodName);

        SlowBrowser::setScenarioName($scenarioLabel);

        if (static::$activeScenarioId !== null && static::$activeScenarioId !== $scenarioId) {
            try {
                static::closeAll();
            } catch (\Throwable $e) {
                // Abaikan jika browser sudah tertutup
            }
        } elseif (static::$activeScenarioId === $scenarioId && collect(static::$browsers)->isNotEmpty()) {
            foreach (static::$browsers as $existingBrowser) {
                try {
                    $existingBrowser->driver->manage()->deleteAllCookies();
                } catch (\Throwable $e) {
                    // Abaikan jika gagal hapus cookie
                }
            }
        }

        static::$activeScenarioId = $scenarioId;

        if (! static::$shutdownRegistered) {
            static::$shutdownRegistered = true;
            register_shutdown_function(function () {
                try {
                    static::closeAll();
                } catch (\Throwable $e) {
                    // Abaikan
                }
            });
        }

        parent::browse(function (...$browsers) use ($callback) {
            if (isset($browsers[0]) && $browsers[0] instanceof SlowBrowser) {
                $browsers[0]->showHud('Memulai skenario...');
            }

            $startPause = (int) env('DUSK_START_PAUSE', 800);
            if ($startPause > 0 && isset($browsers[0])) {
                $browsers[0]->pause($startPause);
            }

            $failed = false;
            try {
                $callback(...$browsers);
            } catch (\Throwable $e) {
                $failed = true;
                if (isset($browsers[0]) && $browsers[0] instanceof SlowBrowser) {
                    $browsers[0]->showHud('GAGAL: '.$e->getMessage(), '#dc2626');
                }
                throw $e;
            } finally {
                if (! $failed && isset($browsers[0]) && $browsers[0] instanceof SlowBrowser) {
                    $browsers[0]->showHud('PASSED — Test case selesai!', '#16a34a');
                }

                $endPause = (int) env('DUSK_END_PAUSE', 2000);
                if ($endPause > 0 && isset($browsers[0])) {
                    try {
                        $browsers[0]->pause($endPause);
                    } catch (\Throwable $e) {
                        // Abaikan jika browser sudah tertutup
                    }
                }
            }
        });
    }

    /**
     * Hanya tutup browser di tearDown jika bukan bagian dari test skenario yang berurutan;
     * untuk TS yang sama, browser tetap terbuka dan baru ditutup saat pindah ke TS berikutnya.
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        $classShort = (new \ReflectionClass($this))->getShortName();
        if (ScenarioMap::scenarioId($classShort) === null) {
            try {
                static::closeAll();
            } catch (\Throwable $e) {
                // Abaikan jika browser sudah tertutup
            }
        }
    }
}