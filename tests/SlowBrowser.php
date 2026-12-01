<?php

namespace Tests;

use Laravel\Dusk\Browser;

class SlowBrowser extends Browser
{
    /**
     * Durasi jeda (milidetik) antar aksi saat visual browser aktif (--browse).
     * Nilai default: 1500ms (1.5 detik) agar aksi robot terlihat sangat santai dan jelas di layar.
     */
    public static int $slowMotionMs = 1500;

    /**
     * Tampilkan penjelasan narasi di terminal dan overlay banner mengambang di layar browser.
     */
    public function showOverlay(string $message, string $type = 'info'): self
    {
        // 1. Tampilkan di terminal secara langsung (real-time)
        fwrite(STDERR, "\n  ▶ {$message}\n");

        if (static::$slowMotionMs <= 0) {
            return $this;
        }

        // 2. Suntikkan badge penjelasan visual di atas halaman browser
        try {
            $escaped = addslashes(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
            $color = match ($type) {
                'success' => '#4ade80', // hijau cerah
                'warn' => '#fbbf24',    // kuning/amber
                'step' => '#38bdf8',    // cyan
                default => '#e2e8f0',   // putih/abu terang
            };
            $border = match ($type) {
                'success' => '#22c55e',
                'warn' => '#f59e0b',
                'step' => '#0ea5e9',
                default => '#64748b',
            };

            $this->script("
                (function() {
                    let overlay = document.getElementById('dusk-live-explanation');
                    if (!overlay) {
                        overlay = document.createElement('div');
                        overlay.id = 'dusk-live-explanation';
                        overlay.style.position = 'fixed';
                        overlay.style.top = '16px';
                        overlay.style.left = '50%';
                        overlay.style.transform = 'translateX(-50%)';
                        overlay.style.backgroundColor = 'rgba(15, 23, 42, 0.94)';
                        overlay.style.borderRadius = '10px';
                        overlay.style.padding = '10px 24px';
                        overlay.style.fontFamily = 'system-ui, -apple-system, Segoe UI, sans-serif';
                        overlay.style.fontSize = '14px';
                        overlay.style.fontWeight = '600';
                        overlay.style.letterSpacing = '0.3px';
                        overlay.style.zIndex = '99999999';
                        overlay.style.pointerEvents = 'none';
                        overlay.style.transition = 'all 0.25s ease-in-out';
                        overlay.style.boxShadow = '0 10px 25px -5px rgba(0,0,0,0.5), 0 0 10px rgba(56, 189, 248, 0.25)';
                        document.body.appendChild(overlay);
                    }
                    overlay.style.color = '{$color}';
                    overlay.style.border = '1.5px solid {$border}';
                    overlay.innerHTML = '{$escaped}';
                })();
            ");
        } catch (\Throwable $e) {
            // Abaikan jika halaman sedang navigasi / reload
        }

        return $this;
    }

    /**
     * Berikan penjelasan langkah pengujian tingkat tinggi (Test Step).
     */
    public function step(string $message): self
    {
        $this->showOverlay("⚡ " . $message, 'step');

        return $this->stepPause();
    }

    /**
     * Berikan penjelasan keberhasilan verifikasi (Success Assertion).
     */
    public function success(string $message): self
    {
        $this->showOverlay("✅ " . $message, 'success');

        return $this->stepPause();
    }

    /**
     * Berikan catatan informasi (Info Note).
     */
    public function note(string $message): self
    {
        $this->showOverlay("ℹ️ " . $message, 'info');

        return $this->stepPause();
    }

    /**
     * Berikan jeda setelah aksi dieksekusi agar tampak visual di layar pengguna.
     */
    protected function stepPause(): self
    {
        if (static::$slowMotionMs > 0) {
            $this->pause(static::$slowMotionMs);
        }

        return $this;
    }

    public function visit($url)
    {
        parent::visit($url);
        $this->showOverlay("🌐 Membuka halaman: " . $url, 'info');

        return $this->stepPause();
    }

    public function visitRoute($route, $parameters = [])
    {
        parent::visitRoute($route, $parameters);
        $this->showOverlay("🌐 Mengakses rute: " . $route, 'info');

        return $this->stepPause();
    }

    public function type($field, $value)
    {
        $preview = mb_strlen($value) > 30 ? mb_substr($value, 0, 30) . '...' : $value;
        $this->showOverlay("⌨️ Mengisi '{$field}': \"{$preview}\"", 'info');
        parent::type($field, $value);

        return $this->stepPause();
    }

    public function clear($field)
    {
        $this->showOverlay("🧹 Mengosongkan isian '{$field}'", 'info');
        parent::clear($field);

        return $this->stepPause();
    }

    public function select($field, $value = null)
    {
        $this->showOverlay("🔽 Memilih dropdown '{$field}'", 'info');
        parent::select($field, $value);

        return $this->stepPause();
    }

    public function click($selector = null)
    {
        $this->showOverlay("🖱️ Mengklik elemen '{$selector}'", 'info');
        parent::click($selector);

        return $this->stepPause();
    }

    public function press($button)
    {
        $this->showOverlay("🖱️ Menekan tombol '{$button}'", 'info');
        parent::press($button);

        return $this->stepPause();
    }

    public function clickLink($link, $element = 'a')
    {
        $this->showOverlay("🔗 Mengklik link '{$link}'", 'info');
        parent::clickLink($link, $element);

        return $this->stepPause();
    }

    public function check($field, $value = null)
    {
        $this->showOverlay("☑️ Mencentang checkbox '{$field}'", 'info');
        parent::check($field, $value);

        return $this->stepPause();
    }

    public function uncheck($field, $value = null)
    {
        $this->showOverlay("⬜ Menghapus centang '{$field}'", 'info');
        parent::uncheck($field, $value);

        return $this->stepPause();
    }

    public function radio($field, $value)
    {
        $this->showOverlay("🔘 Memilih radio '{$field}'", 'info');
        parent::radio($field, $value);

        return $this->stepPause();
    }

    public function attach($field, $path)
    {
        $file = basename($path);
        $this->showOverlay("📎 Melampirkan berkas bukti: '{$file}'", 'info');
        parent::attach($field, $path);

        return $this->stepPause();
    }
}
