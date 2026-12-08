<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use Tests\Support\SlowBrowser;

abstract class DuskTestCase extends BaseTestCase
{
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
                if ($status && str_contains($status, 'ready')) {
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
        // Jangan matikan ChromeDriver antar test class agar koneksi port 9515 di Windows selalu stabil
    }

    protected function setUp(): void
    {
        parent::setUp();

        Browser::$supportsRemoteLogs = [];

            static::startChromeDriver(['--port=9515']);

            // Tunggu ChromeDriver siap menerima koneksi di Windows
            for ($i = 0; $i < 20; $i++) {
                usleep(250000);
                $connection = @fsockopen('127.0.0.1', 9515);
                if (is_resource($connection)) {
                    fclose($connection);
                    break;
                }
            }
        }
    }

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Slow-motion interaksi otomatis (menambahkan jeda setiap kali ada aksi)
        \Laravel\Dusk\Browser::macro('slowMo', function (int $ms = 1000) {
            /** @var \Laravel\Dusk\Browser $this */
            return $this->pause($ms);
        });
    }

    /**
     * Determine if Dusk should run in headless mode.
     */
    protected function hasHeadlessDisabled(): bool
    {
        $argv = implode(' ', $_SERVER['argv'] ?? []);

        return isset($_SERVER['DUSK_HEADLESS_DISABLED']) ||
               isset($_ENV['DUSK_HEADLESS_DISABLED']) ||
               getenv('DUSK_HEADLESS_DISABLED') !== false ||
               str_contains($argv, '--browse') ||
               str_contains($argv, 'browse');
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
        parent::browse(function (...$browsers) use ($callback) {
            $callback(...$browsers);

            $endPause = (int) env('DUSK_END_PAUSE', 1500);
            if ($endPause > 0 && isset($browsers[0])) {
                $browsers[0]->pause($endPause);
            }
        });
    }

    /**
     * Tutup browser secara bersih setelah setiap test method selesai
     * untuk mencegah kebocoran sesi, tab gantung, atau crash ChromeDriver di Windows.
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        try {
            static::closeAll();
        } catch (\Throwable $e) {
            // Abaikan jika browser sudah tertutup
        }
    }
}