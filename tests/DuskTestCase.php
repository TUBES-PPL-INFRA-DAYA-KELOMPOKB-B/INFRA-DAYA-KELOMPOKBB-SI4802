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
        }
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

        if (file_exists('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
        } elseif (file_exists('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe')) {
            $options->setBinary('C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe');
        }

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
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
