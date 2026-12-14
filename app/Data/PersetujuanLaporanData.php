<?php

namespace App\Data;

class PersetujuanLaporanData
{
    public readonly ?string $prioritas;

    public readonly ?string $catatan;

    public function __construct(array $attributes = [])
    {
        $this->prioritas = array_key_exists('prioritas', $attributes) ? $attributes['prioritas'] : 'sedang';
        $this->catatan = $attributes['catatan'] ?? null;
    }

    public static function from(array $attributes = []): self
    {
        return new self($attributes);
    }
}
