<?php

namespace Tests\Browser\PBI23;

use Tests\DuskTestCase;

class TC_ANON_05_MemblokirLaporanTanpaVerifikasiRecaptchaTest extends DuskTestCase
{
    /**
     * TC-ANON-05 (Exception):
     * GUEST1 mengirimkan formulir tanpa menyelesaikan verifikasi reCAPTCHA.
     */
    public function test_tc_anon_05_memblokir_laporan_tanpa_verifikasi_recaptcha(): void
    {
        $this->markTestSkipped('Widget & validasi reCAPTCHA belum diimplementasikan pada form pelaporan publik.');
    }
}
