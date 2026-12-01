<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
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
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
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

        if (file_exists('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe');
        } elseif (file_exists('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
        }

        $url = $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515';
        $capabilities = DesiredCapabilities::chrome()->setCapability(
            ChromeOptions::CAPABILITY, $options
        );

        $attempts = 3;
        while ($attempts > 0) {
            try {
                return RemoteWebDriver::create($url, $capabilities, 10000, 30000);
            } catch (\Exception $e) {
                $attempts--;
                if ($attempts <= 0) {
                    throw $e;
                }
                sleep(1);
            }
        }

        return RemoteWebDriver::create($url, $capabilities);
    }
}
