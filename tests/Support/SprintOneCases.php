<?php

namespace Tests\Support;

use App\Models\{User, LaporanKerusakan, DisposisiPenugasan, RiwayatStatus, KategoriInfrastruktur, Kelurahan};
use App\Services\{DisposisiService, PetugasService};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\{DB, Hash};
use Laravel\Dusk\Browser;
use Symfony\Component\Process\Process;

trait SprintOneCases
{
    private User $admin, $petugas, $nonaktif, $warga, $pimpinan;
    private LaporanKerusakan $laporan;
    private DisposisiPenugasan $surat;
    private array $reports = [], $users = [];
    private string $tag, $newEmail;
    private const PASS = 'TesDusk123!x';

    private function executeTc(string $class): void
    {
        static::$browsers ??= collect();
        $short = class_basename($class);
        $this->reports = $this->users = [];
        $this->tag = 'Uji'.bin2hex(random_bytes(5));
        $this->newEmail = strtolower($this->tag).'baru@example.test';
        $this->assertFalse(User::where('email',$this->newEmail)->exists());
        auth()->forgetGuards();
        session()->flush();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        try {
            $hash = Hash::make(self::PASS);
            foreach (['admin','petugas','nonaktif','warga','pimpinan'] as $key) {
                $user = User::factory()->create([
                    'name' => 'AAA '.$this->tag.' '.$key,
                    'email' => strtolower($this->tag).$key.'@example.test',
                    'phone' => '081'.random_int(100000000,999999999),
                    'password' => $hash, 'role' => $key === 'nonaktif' ? 'petugas' : $key,
                    'is_active' => $key !== 'nonaktif',
                ]);
                $this->users[] = $user->id;
                $this->{$key} = $user;
            }
            $this->laporan = $this->report();
            if (str_starts_with($short, 'TC18')) {
                $this->surat = $this->assign();
            }
            $this->browse(function (Browser $browser) use ($class, $short) {
                SlowBrowser::setScenarioName(ScenarioMap::resolve($short));
                $browser->driver->manage()->deleteAllCookies();
                if (!in_array(substr($short,0,7), ['TC16_18','TC17_24','TC18_16','TC17_19','TC17_20'], true)) {
                    $browser->loginAs($this->admin);
                }
                $class::steps()->call($this, $browser);
            });
        } finally {
            auth()->forgetGuards();
            DB::transaction(function () {
                RiwayatStatus::whereIn('laporan_id', $this->reports)->delete();
                DisposisiPenugasan::whereIn('laporan_id', $this->reports)->delete();
                LaporanKerusakan::whereIn('id', $this->reports)->delete();
                User::whereIn('id', $this->users)->orWhere('email', $this->newEmail)->delete();
            });
        }
    }

    private function report(string $status = 'diproses'): LaporanKerusakan
    {
        $row = LaporanKerusakan::create([
            'nomor_tiket' => 'LAP-'.now()->format('Ymd').'-'.random_int(100000,999999),
            'warga_id' => $this->warga->id,
            'kategori_id' => KategoriInfrastruktur::firstOrFail()->id,
            'kelurahan_id' => Kelurahan::firstOrFail()->id,
            'judul' => 'Jalan Dago '.$this->tag.' '.count($this->reports),
            'deskripsi_kondisi' => 'Aspal berlubang di Dago.',
            'lokasi_spesifik' => 'Depan SPBU Dago',
            'latitude' => -6.885, 'longitude' => 107.6136,
            'foto_bukti_sebelum' => 'reports/foto_sebelum.jpg',
            'status' => $status, 'prioritas' => 'tinggi',
        ]);
        $this->reports[] = $row->id;
        return $row;
    }

    private function assign(?LaporanKerusakan $row = null): DisposisiPenugasan
    {
        return app(DisposisiService::class)->createDisposisi(
            ($row ?? $this->laporan)->id, $this->admin->id, $this->petugas->id,
            now()->addWeek()->toDateString(), 'Perbaiki aspal '.$this->tag
        );
    }

    private function payload(): array
    {
        return ['laporan_id' => $this->laporan->id, 'petugas_id' => $this->petugas->id,
            'tenggat_waktu' => now()->addWeek()->toDateString(), 'catatan_instruksi' => 'Perbaiki aspal '.$this->tag];
    }

    private function identity(): array
    {
        return ['name' => 'AAA Baru '.$this->tag, 'email' => $this->newEmail,
            'phone' => '082'.random_int(100000000,999999999)];
    }

    private function registration(): array
    {
        return $this->identity() + ['password' => self::PASS, 'password_confirmation' => self::PASS];
    }

    private function countTasks(): int
    {
        return DisposisiPenugasan::where('laporan_id', $this->laporan->id)->count();
    }

    private function rejectTask(array $changes, string $field): void
    {
        $before = $this->countTasks();
        $this->actingAs($this->admin)->post('/admin/disposisi', $changes + $this->payload())
            ->assertSessionHasErrors($field);
        $this->assertSame($before, $this->countTasks());
        session()->forget('errors');
    }

    private function access(array $requests, bool $guest): void
    {
        foreach ($guest ? [null] : [$this->warga, $this->petugas, $this->pimpinan] as $actor) {
            foreach ($requests as [$verb, $uri]) {
                auth()->forgetGuards();
                session()->flush();
                if ($actor) {
                    $this->actingAs($actor);
                }
                $response = $this->call($verb, $uri);
                if ($guest) {
                    $response->assertRedirect(route('login'));
                } else {
                    $response->assertForbidden();
                }
            }
        }
    }

    // Batasi kueri lokal tanpa mengosongkan tabel.
    private function hiddenRows(string $model, \Closure $check): void
    {
        $before = Model::getAllGlobalScopes();
        try {
            $model::addGlobalScope('dusk_empty', fn ($q) => $model === User::class
                ? $q->where('role','!=','petugas') : $q->whereRaw('1=0'));
            $this->actingAs($this->admin);
            $check();
        } finally {
            Model::setAllGlobalScopes($before);
        }
    }

    private function toggle(Browser $b, User $user): void
    {
        $b->visit('/admin/petugas?search='.urlencode($user->email))
            ->click('@btn-toggle-'.$user->id)->waitFor('@btn-confirm-toggle-'.$user->id)
            ->click('@btn-confirm-toggle-'.$user->id);
    }

    private function printPreview(Browser $browser, string $page): void
    {
        $html = $this->actingAs($this->admin)->get($page.'/cetak')
            ->assertOk()->assertSee($this->surat->nomor_surat_tugas)
            ->assertSee('window.print()')->assertSee('.no-print')->getContent();
        // Tirukan dialog yang langsung ditutup. Jangan kirim pekerjaan ke printer.
        $stub = '<script>window.print=function(){parent.__duskPrint=true;};window.close=function(){};</script>';
        $doc = json_encode($stub.$html, JSON_THROW_ON_ERROR | JSON_HEX_TAG);
        $browser->script("window.__duskPrint=false;const frame=document.createElement('iframe');frame.id='uji-cetak';frame.srcdoc=$doc;document.body.appendChild(frame);");
        $browser->waitUntil("document.getElementById('uji-cetak').contentDocument?.body?.innerText.length > 0");
        $browser->script("const doc=document.getElementById('uji-cetak').contentDocument;if(!window.__duskPrint) doc.querySelector('[onclick*=print]')?.click();");
        $browser->waitUntil('window.__duskPrint === true', 8);
        $browser->script("document.getElementById('uji-cetak').remove()");
    }

    private function pdf()
    {
        $response = $this->actingAs($this->admin)->get('/admin/surat-tugas/'.$this->surat->id.'/pdf');
        $response->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('%%EOF', $response->getContent());
        return $response;
    }

    private function pdfText(): string
    {
        $pdf = $this->pdf();
        $cmd = (new \Symfony\Component\Process\ExecutableFinder())->find('pdftotext');
        if (!$cmd) {
            $this->markTestSkipped('Pasang Poppler dengan brew install poppler untuk membaca isi PDF.');
        }
        $process = new Process([$cmd, '-layout', '-', '-']);
        $process->setInput($pdf->getContent())->mustRun();
        return $process->getOutput();
    }

    private function pdfFault(): \Illuminate\Testing\TestResponse
    {
        $facade = \Barryvdh\DomPDF\Facade\Pdf::class;
        $real = $facade::getFacadeRoot();
        try {
            $facade::swap(new class {
                public function loadView(...$args) { throw new \RuntimeException('Simulasi PDF gagal'); }
            });
            return $this->actingAs($this->admin)->get('/admin/surat-tugas/'.$this->surat->id.'/pdf');
        } finally {
            $facade::swap($real);
        }
    }

    private function rollbackCheck(string $model, \Closure $write): void
    {
        $original = Model::getEventDispatcher();
        Model::setEventDispatcher(clone $original);
        try {
            $model::saved(fn () => throw new \RuntimeException('Simulasi rollback'));
            try {
                $write();
                $this->fail('Gangguan penyimpanan tidak terpicu.');
            } catch (\RuntimeException $error) {
                $this->assertSame('Simulasi rollback', $error->getMessage());
            }
        } finally {
            Model::setEventDispatcher($original);
        }
    }

    private function race(bool $toggle): void
    {
        $driver = DB::connection()->getDriverName();
        $env = ['DB_CONNECTION' => DB::getDefaultConnection()];
        if ($driver === 'sqlite') {
            $file = realpath(DB::connection()->getDatabaseName());
            if (!$file || !is_file($file)) {
                $this->markTestSkipped('SQLite harus berupa file bersama atau gunakan MySQL khusus Dusk.');
            }
            $env['DB_DATABASE'] = $file;
        } elseif (!in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            $this->markTestSkipped('Driver belum didukung untuk dua proses: '.$driver);
        }
        $worker = <<<'CODE'
fwrite(STDERR, "Worker memulai Laravel.\n");
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
fwrite(STDERR, "Worker memeriksa data uji.\n");
[, $job, $report, $admin, $staff, $ticket, $tag] = $argv;
if (!\App\Models\LaporanKerusakan::whereKey($report)->where('nomor_tiket',$ticket)->exists()
    || !\App\Models\User::whereKey($staff)->where('name','like','%'.$tag.'%')->exists()
    || !\App\Models\User::whereKey($admin)->where('name','like','%'.$tag.'%')->exists()) {
    throw new RuntimeException('Database worker tidak sama dengan Dusk.');
}
fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if (trim(fgets(STDIN)) !== 'GO') exit(2);
try {
    $ok = $job === 'toggle'
        ? app(\App\Services\PetugasService::class)->toggleStatus((int)$staff)['success']
        : (bool)app(\App\Services\DisposisiService::class)->createDisposisi((int)$report,(int)$admin,(int)$staff,now()->addWeek()->toDateString(),'Perbaiki jalan Dago');
    echo $ok ? 'ACCEPT' : 'REJECT';
} catch (\InvalidArgumentException $e) {
    if (!str_contains($e->getMessage(), 'sudah memiliki disposisi')
        && !str_contains($e->getMessage(), 'sedang tidak aktif')) {
        throw $e;
    }
    echo 'REJECT';
}
CODE;
        $jobs = $streams = [];
        try {
            foreach (['assign', $toggle ? 'toggle' : 'assign'] as $action) {
                $stream = new \Symfony\Component\Process\InputStream();
                $job = new Process([PHP_BINARY,'-r',$worker,$action,(string)$this->laporan->id,
                    (string)$this->admin->id,(string)$this->petugas->id,$this->laporan->nomor_tiket,$this->tag],base_path(),$env);
                $job->setTimeout(30)->setInput($stream)->start();
                $jobs[] = $job;
                $streams[] = $stream;
            }
            $this->waitForRaceWorkers($jobs, true);
            foreach ($streams as $stream) {
                $stream->write("GO\n");
                $stream->close();
            }
            $this->waitForRaceWorkers($jobs, false);
            $results = [];
            foreach ($jobs as $job) {
                $this->assertSame(0,$job->wait(),$job->getErrorOutput());
                $output = trim($job->getOutput());
                $this->assertMatchesRegularExpression('/(ACCEPT|REJECT)$/', $output);
                $results[] = str_ends_with($output,'ACCEPT');
            }
            $this->assertSame(1,count(array_filter($results)));
            $this->assertSame($toggle && !$results[0] ? 0 : 1,$this->countTasks());
            $this->assertSame($this->countTasks() === 1,(bool)$this->petugas->fresh()->is_active);
        } finally {
            foreach ($jobs as $job) { if ($job->isRunning()) $job->stop(); }
        }
    }

    /** @param list<Process> $jobs */
    private function waitForRaceWorkers(array $jobs, bool $waitingForReady): void
    {
        $phase = $waitingForReady ? 'menunggu READY' : 'menunggu hasil setelah GO';

        do {
            $pending = false;

            foreach ($jobs as $index => $job) {
                $running = $job->isRunning();
                if (!$waitingForReady && !$running) {
                    continue;
                }

                // start() bisa sudah membaca READY. Periksa seluruh stdout.
                if ($waitingForReady && $running && preg_match('/^READY$/m', $job->getOutput())) {
                    continue;
                }

                if (!$running) {
                    $this->fail(sprintf(
                        "Worker %d berhenti saat %s.\n%s%s",
                        $index + 1, $phase, $job->getOutput(), $job->getErrorOutput()
                    ));
                }

                try {
                    $job->checkTimeout();
                } catch (\Symfony\Component\Process\Exception\ProcessTimedOutException $error) {
                    throw new \RuntimeException(sprintf(
                        "Worker %d timeout saat %s.\n%s%s",
                        $index + 1, $phase, $job->getOutput(), $job->getErrorOutput()
                    ), 0, $error);
                }

                $pending = true;
            }

            if ($pending) {
                usleep(20_000);
            }
        } while ($pending);
    }
}
