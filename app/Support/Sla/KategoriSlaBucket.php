<?php

namespace App\Support\Sla;

/**
 * Akumulator metrik capaian SLA untuk satu kategori infrastruktur.
 */
class KategoriSlaBucket
{
    public readonly int $id;

    public readonly string $namaKategori;

    public readonly int $targetResponJam;

    public readonly int $targetSelesaiJam;

    public int $totalTerukur = 0;

    public int $memenuhiRespon = 0;

    public int $melewatiRespon = 0;

    public int $memenuhiSelesai = 0;

    public int $melewatiSelesai = 0;

    public function __construct(object $row)
    {
        $this->id = (int) $row->id;
        $this->namaKategori = (string) $row->nama_kategori;
        $this->targetResponJam = (int) $row->target_respon_jam;
        $this->targetSelesaiJam = (int) $row->target_selesai_jam;
    }

    public function record(bool $responMet, bool $selesaiMet): void
    {
        $this->totalTerukur++;

        if ($responMet) {
            $this->memenuhiRespon++;
        } else {
            $this->melewatiRespon++;
        }

        if ($selesaiMet) {
            $this->memenuhiSelesai++;
        } else {
            $this->melewatiSelesai++;
        }
    }

    public function responPersen(): float
    {
        return $this->totalTerukur > 0
            ? round(($this->memenuhiRespon / $this->totalTerukur) * 100, 1)
            : 0.0;
    }

    public function selesaiPersen(): float
    {
        return $this->totalTerukur > 0
            ? round(($this->memenuhiSelesai / $this->totalTerukur) * 100, 1)
            : 0.0;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDetailArray(string $responLabel, string $selesaiLabel): array
    {
        $hasData = $this->totalTerukur > 0;

        return [
            'id' => $this->id,
            'nama_kategori' => $this->namaKategori,
            'target_respon_jam' => $this->targetResponJam,
            'target_selesai_jam' => $this->targetSelesaiJam,
            'total_terukur' => $this->totalTerukur,
            'memenuhi_respon' => $this->memenuhiRespon,
            'melewati_respon' => $this->melewatiRespon,
            'memenuhi_selesai' => $this->memenuhiSelesai,
            'melewati_selesai' => $this->melewatiSelesai,
            'respon_persen' => $hasData ? $this->responPersen() : null,
            'respon_label' => $responLabel,
            'selesai_persen' => $hasData ? $this->selesaiPersen() : null,
            'selesai_label' => $selesaiLabel,
        ];
    }
}

