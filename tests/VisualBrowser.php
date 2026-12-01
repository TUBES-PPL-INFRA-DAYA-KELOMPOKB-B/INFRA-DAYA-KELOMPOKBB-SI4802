<?php

namespace Tests;

use Laravel\Dusk\Browser;

class VisualBrowser extends Browser
{
    /**
     * Waktu tunda per karakter dalam milidetik saat mengetik lambat.
     */
    public static int $typeDelayMs = 90;

    /**
     * Waktu jeda sebelum aksi interaksi dilakukan (milidetik).
     */
    public static int $preActionDelayMs = 400;

    /**
     * Waktu jeda setelah aksi interaksi dilakukan (milidetik).
     */
    public static int $postActionDelayMs = 700;

    /**
     * Kunjungi URL dengan jeda observasi visual.
     *
     * @param  string|\Laravel\Dusk\Page  $url
     * @return $this
     */
    public function visit($url)
    {
        parent::visit($url);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Ketik ke dalam field secara perlahan (slow typing) karakter per karakter
     * agar seluruh proses pengisian data dapat disaksikan bersama di layar.
     *
     * @param  string  $field
     * @param  string  $value
     * @return $this
     */
    public function type($field, $value)
    {
        $this->pause(static::$preActionDelayMs);

        if ($value === '' || $value === null) {
            $this->clear($field);
            $this->pause(300);

            return $this;
        }

        $this->clear($field)->appendSlowly($field, (string) $value, static::$typeDelayMs);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Ketik perlahan dengan jeda eksplisit per karakter.
     *
     * @param  string  $field
     * @param  string  $value
     * @param  int  $pause
     * @return $this
     */
    public function typeSlowly($field, $value, $pause = 100)
    {
        $this->pause(static::$preActionDelayMs);
        parent::typeSlowly($field, (string) $value, max($pause, static::$typeDelayMs));
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Pilih opsi dropdown secara perlahan dengan jeda agar audiens dapat melihat
     * elemen dropdown yang sedang diklik dan opsi yang dipilih.
     *
     * @param  string  $field
     * @param  string|array|null  $value
     * @return $this
     */
    public function select($field, $value = null)
    {
        $this->pause(static::$preActionDelayMs);
        parent::select($field, $value);
        $this->pause(static::$postActionDelayMs + 300);

        return $this;
    }

    /**
     * Klik elemen dengan jeda observasi visual.
     *
     * @param  string|null  $selector
     * @return $this
     */
    public function click($selector = null)
    {
        $this->pause(static::$preActionDelayMs);
        parent::click($selector);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Tekan tombol dengan jeda observasi visual.
     *
     * @param  string  $button
     * @return $this
     */
    public function press($button)
    {
        $this->pause(static::$preActionDelayMs);
        parent::press($button);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Check checkbox dengan jeda observasi visual.
     *
     * @param  string  $field
     * @param  string|null  $value
     * @return $this
     */
    public function check($field, $value = null)
    {
        $this->pause(static::$preActionDelayMs);
        parent::check($field, $value);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Uncheck checkbox dengan jeda observasi visual.
     *
     * @param  string  $field
     * @param  string|null  $value
     * @return $this
     */
    public function uncheck($field, $value = null)
    {
        $this->pause(static::$preActionDelayMs);
        parent::uncheck($field, $value);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Radio option dengan jeda observasi visual.
     *
     * @param  string  $field
     * @param  string  $value
     * @return $this
     */
    public function radio($field, $value)
    {
        $this->pause(static::$preActionDelayMs);
        parent::radio($field, $value);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }

    /**
     * Attach file upload dengan jeda observasi visual.
     *
     * @param  string  $field
     * @param  string  $path
     * @return $this
     */
    public function attach($field, $path)
    {
        $this->pause(static::$preActionDelayMs);
        parent::attach($field, $path);
        $this->pause(static::$postActionDelayMs);

        return $this;
    }
}
