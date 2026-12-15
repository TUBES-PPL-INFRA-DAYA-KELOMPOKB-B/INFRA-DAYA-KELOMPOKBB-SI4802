<?php

namespace Tests\Browser\PBI17;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\PreservedDatabaseMigrations;
use Tests\Support\SprintOneCases;

/**
 * TC17-11 [Normal]
 * Prasyarat: Admin serta petugas aktif dan nonaktif.
 * Langkah Pengujian: Email Sendiri.
 * Input: Format dan keunikan email (fixture unik per TC).
 * Expected Output: Perubahan nama dengan email lama diperbolehkan.
 */
class TC17_11_EmailSendiriTest extends DuskTestCase
{
    use PreservedDatabaseMigrations, SprintOneCases;

    public function test_tc17_11_email_sendiri(): void
    {
        $this->executeTc(self::class);
    }

    public static function steps(): \Closure
    {
        return function (Browser $b): void {
            $url = '/admin/petugas';
            $p = $this->petugas;
            $detail = $url.'/'.$p->id;
            $name = 'AAA Teknisi '.$this->tag;
            $b->visit($detail.'/edit')->type('@input-name',$name)->press('@btn-submit')->waitForText($name);
            $this->assertSame($p->email,$p->fresh()->email);
            $this->assertSame('petugas',$p->fresh()->role);
        };
    }
}
