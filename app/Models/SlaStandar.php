<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaStandar extends Model
{
    use HasFactory;

    public const DEFAULT_TARGET_RESPON_JAM = 24;

    public const DEFAULT_TARGET_SELESAI_JAM = 168;

    protected $table = 'sla_standar';

    protected $fillable = [
        'kategori_id',
        'target_respon_jam',
        'target_selesai_jam',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'kategori_id' => 'integer',
            'target_respon_jam' => 'integer',
            'target_selesai_jam' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriInfrastruktur::class, 'kategori_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
