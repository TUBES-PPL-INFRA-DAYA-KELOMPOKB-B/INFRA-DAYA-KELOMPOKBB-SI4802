<?php

namespace Tests\Feature;

use App\Http\Requests\KecamatanRequest;
use App\Http\Requests\KelurahanRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class WilayahRequestTest extends TestCase
{
    use RefreshDatabase;

    private function makeRequest(string $class, array $data = []): mixed
    {
        $request = new $class();
        $request->merge($data);
        $request->setRouteResolver(fn () => new class {
            public function parameter(string $name, mixed $default = null): mixed
            {
                return $default;
            }
        });

        return $request;
    }

    public function test_kecamatan_valid(): void
    {
        $request = $this->makeRequest(KecamatanRequest::class);
        $validator = Validator::make([
            'kode_kecamatan' => 'KEC01',
            'nama_kecamatan' => 'Coblong',
        ], $request->rules(), $request->messages());

        $this->assertFalse($validator->fails());
    }

    public function test_kecamatan_kosong(): void
    {
        $request = $this->makeRequest(KecamatanRequest::class);
        $validator = Validator::make([
            'kode_kecamatan' => '',
            'nama_kecamatan' => '',
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertSame('Kode kecamatan wajib diisi.', $validator->errors()->first('kode_kecamatan'));
        $this->assertSame('Nama kecamatan wajib diisi.', $validator->errors()->first('nama_kecamatan'));
    }

    public function test_kecamatan_kode_duplikat(): void
    {
        DB::table('kecamatan')->insert([
            'kode_kecamatan' => 'KEC01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $request = $this->makeRequest(KecamatanRequest::class);
        $validator = Validator::make([
            'kode_kecamatan' => 'KEC01',
            'nama_kecamatan' => 'Bandung Wetan',
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertSame('Kode kecamatan tersebut sudah terdaftar.', $validator->errors()->first('kode_kecamatan'));
    }

    public function test_kecamatan_kode_lebih_dari_10_karakter(): void
    {
        $request = $this->makeRequest(KecamatanRequest::class);
        $validator = Validator::make([
            'kode_kecamatan' => '12345678901',
            'nama_kecamatan' => 'Coblong',
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertSame('Kode kecamatan maksimal 10 karakter.', $validator->errors()->first('kode_kecamatan'));
    }

    public function test_kelurahan_valid(): void
    {
        $kecamatanId = DB::table('kecamatan')->insertGetId([
            'kode_kecamatan' => 'KEC01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $request = $this->makeRequest(KelurahanRequest::class);
        $validator = Validator::make([
            'kecamatan_id' => $kecamatanId,
            'kode_kelurahan' => 'KEL01',
            'nama_kelurahan' => 'Dago',
        ], $request->rules(), $request->messages());

        $this->assertFalse($validator->fails());
    }

    public function test_kelurahan_kosong(): void
    {
        $request = $this->makeRequest(KelurahanRequest::class);
        $validator = Validator::make([
            'kecamatan_id' => '',
            'kode_kelurahan' => '',
            'nama_kelurahan' => '',
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertSame('Pilihan kecamatan wajib dipilih.', $validator->errors()->first('kecamatan_id'));
        $this->assertSame('Kode kelurahan wajib diisi.', $validator->errors()->first('kode_kelurahan'));
        $this->assertSame('Nama kelurahan wajib diisi.', $validator->errors()->first('nama_kelurahan'));
    }

    public function test_kelurahan_kode_duplikat(): void
    {
        $kecamatanId = DB::table('kecamatan')->insertGetId([
            'kode_kecamatan' => 'KEC01',
            'nama_kecamatan' => 'Coblong',
        ]);
        DB::table('kelurahan')->insert([
            'kecamatan_id' => $kecamatanId,
            'kode_kelurahan' => 'KEL01',
            'nama_kelurahan' => 'Dago',
        ]);

        $request = $this->makeRequest(KelurahanRequest::class);
        $validator = Validator::make([
            'kecamatan_id' => $kecamatanId,
            'kode_kelurahan' => 'KEL01',
            'nama_kelurahan' => 'Lebakgede',
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertSame('Kode kelurahan tersebut sudah terdaftar.', $validator->errors()->first('kode_kelurahan'));
    }

    public function test_kelurahan_kode_lebih_dari_10_karakter(): void
    {
        $kecamatanId = DB::table('kecamatan')->insertGetId([
            'kode_kecamatan' => 'KEC01',
            'nama_kecamatan' => 'Coblong',
        ]);

        $request = $this->makeRequest(KelurahanRequest::class);
        $validator = Validator::make([
            'kecamatan_id' => $kecamatanId,
            'kode_kelurahan' => '12345678901',
            'nama_kelurahan' => 'Dago',
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertSame('Kode kelurahan maksimal 10 karakter.', $validator->errors()->first('kode_kelurahan'));
    }
}
