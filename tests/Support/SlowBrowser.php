<?php

namespace Tests\Support;

use Laravel\Dusk\Browser;

/**
 * Custom Dusk Browser yang menambahkan efek Slow Motion (slow-mo),
 * kursor visual yang bergerak ke elemen target, serta HUD skenario test yang sedang berjalan.
 */
class SlowBrowser extends Browser
{
    protected static string $scenarioName = 'Dusk Browser Test';

    public static function setScenarioName(string $name): void
    {
        static::$scenarioName = $name;
    }

    public function step(string $message): static
    {
        $this->showHud($message, '#2563eb');

        return $this;
    }

    public function success(string $message): static
    {
        $this->showHud($message, '#16a34a');

        return $this;
    }

    /**
     * Tampilkan/perbarui overlay HUD di luar <body> agar tidak mengganggu assertSee/assertDontSee.
     */
    public function showHud(string $step, string $accent = '#2563eb'): void
    {
        try {
            $scenarioJson = json_encode(static::$scenarioName, JSON_UNESCAPED_UNICODE);
            $stepJson = json_encode($step, JSON_UNESCAPED_UNICODE);
            $accentJson = json_encode($accent, JSON_UNESCAPED_UNICODE);

            $this->driver->executeScript(<<<JS
                (function() {
                    const root = document.documentElement;
                    if (!root) return;

                    let hud = document.getElementById('dusk-visual-hud');
                    if (!hud) {
                        hud = document.createElement('div');
                        hud.id = 'dusk-visual-hud';
                        hud.style.cssText = [
                            'position: fixed',
                            'bottom: 16px',
                            'right: 16px',
                            'z-index: 2147483646',
                            'max-width: 440px',
                            'background: rgba(15, 23, 42, 0.92)',
                            'color: #f8fafc',
                            'font-family: ui-sans-serif, system-ui, -apple-system, sans-serif',
                            'font-size: 13px',
                            'line-height: 1.4',
                            'padding: 12px 16px',
                            'border-radius: 10px',
                            'box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35)',
                            'border-left: 5px solid ' + {$accentJson},
                            'pointer-events: none',
                            'backdrop-filter: blur(6px)'
                        ].join(';');
                        root.appendChild(hud);
                    }

                    hud.style.borderLeftColor = {$accentJson};
                    hud.innerHTML = '';

                    const badge = document.createElement('div');
                    badge.style.cssText = 'font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #93c5fd; margin-bottom: 3px;';
                    badge.textContent = 'AUTOMATED TEST RUNNING';

                    const title = document.createElement('div');
                    title.style.cssText = 'font-weight: 700; font-size: 13px; color: #ffffff; margin-bottom: 4px; word-break: break-word;';
                    title.textContent = {$scenarioJson};

                    const stepEl = document.createElement('div');
                    stepEl.style.cssText = 'font-size: 12px; color: #e2e8f0; word-break: break-word;';
                    stepEl.textContent = {$stepJson};

                    hud.appendChild(badge);
                    hud.appendChild(title);
                    hud.appendChild(stepEl);
                })();
            JS);
        } catch (\Throwable $e) {
            // Abaikan jika halaman belum siap (mis. data:, atau sedang redirect/download)
        }
    }

    /**
     * Gerakkan kursor visual ke elemen target secara halus dan tampilkan efek klik jika perlu.
     */
    protected function moveCursorToSelector(?string $selector = null, bool $clickEffect = false): void
    {
        // Kursor visual dinonaktifkan sesuai permintaan pengguna
    }

    /**
     * Konversi selector Dusk (@alias) atau nama field menjadi CSS selector untuk animasi kursor.
     */
    protected function resolveVisualSelector(?string $selector): ?string
    {
        if ($selector === null || $selector === '') {
            return null;
        }

        if (str_starts_with($selector, '@')) {
            return '[dusk="'.substr($selector, 1).'"]';
        }

        if (preg_match('/^[a-zA-Z0-9_-]+$/', $selector)) {
            return "[name=\"{$selector}\"], #{$selector}";
        }

        return $selector;
    }

    /**
     * Berikan jeda waktu (slow-mo) sesuai konfigurasi DUSK_SLOW_MO (default 2000ms).
     */
    protected function slowMo(?int $customMs = null): void
    {
        $envDelay = (int) (env('DUSK_SLOW_MO', 2000));
        if ($envDelay <= 0) {
            return;
        }

        $delay = $customMs !== null ? max($customMs, $envDelay) : $envDelay;
        if ($delay > 0) {
            $this->pause($delay);
        }
    }

    public function visit($url)
    {
        $this->showHud("Membuka halaman: {$url}");
        $result = parent::visit($url);
        $this->showHud("Halaman terbuka: {$url}");
        $this->moveCursorToSelector('body');
        $this->slowMo();
        return $result;
    }

    public function visitRoute($route, $parameters = [])
    {
        $this->showHud("Membuka route: {$route}");
        $result = parent::visitRoute($route, $parameters);
        $this->showHud("Route terbuka: {$route}");
        $this->moveCursorToSelector('body');
        $this->slowMo();
        return $result;
    }

    public function type($field, $value)
    {
        $this->showHud("Mengetik pada '{$field}': {$value}");
        $this->moveCursorToSelector($field, true);

        $charDelay = (int) env('DUSK_TYPE_DELAY', 100);
        if ($charDelay > 0) {
            $this->typeSlowly($field, $value, $charDelay);
        } else {
            parent::type($field, $value);
        }

        $this->slowMo();
        return $this;
    }

    public function clear($field)
    {
        $this->showHud("Mengosongkan field: {$field}");
        $this->moveCursorToSelector($field, true);
        $result = parent::clear($field);
        $this->slowMo(300);
        return $result;
    }

    public function click($selector = null)
    {
        $this->showHud("Mengklik elemen: {$selector}");
        $this->moveCursorToSelector($selector, true);
        $result = parent::click($selector);
        $this->slowMo();
        return $result;
    }

    public function clickLink($link, $element = 'a')
    {
        $this->showHud("Mengklik link: {$link}");
        $this->moveCursorToSelector($element);
        $result = parent::clickLink($link, $element);
        $this->slowMo();
        return $result;
    }

    public function press($button)
    {
        $this->showHud("Menekan tombol: {$button}");
        $this->moveCursorToSelector('button[type="submit"], button, input[type="submit"]', true);
        $result = parent::press($button);
        $this->slowMo();
        return $result;
    }

    public function select($field, $value = null)
    {
        $this->showHud("Memilih '{$value}' pada {$field}");
        $this->moveCursorToSelector($field, true);
        $result = parent::select($field, $value);
        $this->slowMo();
        return $result;
    }

    public function check($field, $value = null)
    {
        $this->showHud("Mencentang: {$field}");
        $this->moveCursorToSelector($field, true);
        $result = parent::check($field, $value);
        $this->slowMo();
        return $result;
    }

    public function uncheck($field, $value = null)
    {
        $this->showHud("Menghapus centang: {$field}");
        $this->moveCursorToSelector($field, true);
        $result = parent::uncheck($field, $value);
        $this->slowMo();
        return $result;
    }

    public function waitFor($selector, $seconds = null)
    {
        $this->showHud("Menunggu elemen: {$selector}");
        $result = parent::waitFor($selector, $seconds);
        $this->moveCursorToSelector($selector);
        $this->slowMo(500);
        return $result;
    }

    public function waitForText($text, $seconds = null, $ignoreCase = false)
    {
        $this->showHud("Menunggu teks: \"{$text}\"");
        $result = parent::waitForText($text, $seconds, $ignoreCase);
        $this->slowMo(500);
        return $result;
    }

    public function waitForLocation($path, $seconds = null)
    {
        $this->showHud("Menunggu URL: {$path}");
        $result = parent::waitForLocation($path, $seconds);
        $this->slowMo(500);
        return $result;
    }

    public function assertSee($text, $ignoreCase = false)
    {
        $this->showHud("Memverifikasi teks tampil: \"{$text}\"");
        $result = parent::assertSee($text, $ignoreCase);
        $this->slowMo(400);
        return $result;
    }

    public function assertDontSee($text, $ignoreCase = false)
    {
        $this->showHud("Memverifikasi teks tidak tampil: \"{$text}\"");
        $result = parent::assertDontSee($text, $ignoreCase);
        $this->slowMo(400);
        return $result;
    }

    public function assertSeeInOrder(array $texts, $ignoreCase = false)
    {
        $this->showHud('Memverifikasi urutan teks: '.implode(' -> ', $texts));
        $body = $this->driver->findElement(\Facebook\WebDriver\WebDriverBy::tagName('body'))->getText();
        $offset = 0;
        foreach ($texts as $text) {
            $pos = $ignoreCase ? mb_stripos($body, $text, $offset) : mb_strpos($body, $text, $offset);
            \PHPUnit\Framework\Assert::assertNotFalse($pos, "Did not see expected text [{$text}] in order.");
            $offset = $pos + mb_strlen($text);
        }
        $this->slowMo(400);
        return $this;
    }

    public function assertPathIs($path)
    {
        $this->showHud("Memverifikasi URL path: {$path}");
        $result = parent::assertPathIs($path);
        $this->slowMo(400);
        return $result;
    }

    public function assertInputValue($field, $value)
    {
        $this->showHud("Memverifikasi nilai {$field} = \"{$value}\"");
        $this->moveCursorToSelector($field);
        $result = parent::assertInputValue($field, $value);
        $this->slowMo(400);
        return $result;
    }

    public function assertVisible($selector)
    {
        $this->showHud("Memverifikasi elemen terlihat: {$selector}");
        $this->moveCursorToSelector($selector);
        $result = parent::assertVisible($selector);
        $this->slowMo(400);
        return $result;
    }

    public function loginAs($userId, $guard = null)
    {
        $this->showHud('Login otomatis sebagai pengguna uji...');
        $result = parent::loginAs($userId, $guard);
        $this->slowMo(400);
        return $result;
    }

    public function storeConsoleLog($name)
    {
        try {
            return parent::storeConsoleLog($name);
        } catch (\Throwable $e) {
            return $this;
        }
    }
}
