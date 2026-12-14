<?php

namespace App\Http\Requests;

class KecamatanRequest extends WilayahRequest
{
    protected function wilayah(): string
    {
        return 'kecamatan';
    }
}
