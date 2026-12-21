<?php

namespace App\Support\Rekap;

use Illuminate\Http\Request;

/**
 * Konteks rute dan URL navigasi untuk halaman Rekapitulasi per Kategori.
 */
class RekapKategoriContext
{
    public readonly bool $isPimpinan;

    public readonly string $indexRouteName;

    public readonly string $showRouteName;

    public readonly string $detailShowRouteName;

    public readonly string $resetRoute;

    public readonly string $retryUrl;

    /**
     * @param  array{isPimpinan: bool, indexRouteName: string, showRouteName: string, detailShowRouteName: string, resetRoute: string, retryUrl: string}  $config
     */
    public function __construct(array $config)
    {
        $this->isPimpinan = $config['isPimpinan'];
        $this->indexRouteName = $config['indexRouteName'];
        $this->showRouteName = $config['showRouteName'];
        $this->detailShowRouteName = $config['detailShowRouteName'];
        $this->resetRoute = $config['resetRoute'];
        $this->retryUrl = $config['retryUrl'];
    }

    public static function fromRequest(Request $request): self
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $indexRouteName = $isPimpinan ? 'pimpinan.rekap-kategori.index' : 'admin.rekap-kategori.index';

        return new self([
            'isPimpinan' => $isPimpinan,
            'indexRouteName' => $indexRouteName,
            'showRouteName' => $isPimpinan ? 'pimpinan.rekap-kategori.show' : 'admin.rekap-kategori.show',
            'detailShowRouteName' => $isPimpinan ? 'pimpinan.rekap.show' : 'admin.rekap.show',
            'resetRoute' => route($indexRouteName),
            'retryUrl' => $request->fullUrl(),
        ]);
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}|null  $activePeriod
     */
    public function backToSummaryUrl(?array $activePeriod): string
    {
        return $activePeriod === null
            ? $this->resetRoute
            : route($this->indexRouteName, $activePeriod);
    }
}
