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

    public function __construct(
        bool $isPimpinan,
        string $indexRouteName,
        string $showRouteName,
        string $detailShowRouteName,
        string $resetRoute,
        string $retryUrl
    ) {
        $this->isPimpinan = $isPimpinan;
        $this->indexRouteName = $indexRouteName;
        $this->showRouteName = $showRouteName;
        $this->detailShowRouteName = $detailShowRouteName;
        $this->resetRoute = $resetRoute;
        $this->retryUrl = $retryUrl;
    }

    public static function fromRequest(Request $request): self
    {
        $isPimpinan = $request->routeIs('pimpinan.*');
        $indexRouteName = $isPimpinan ? 'pimpinan.rekap-kategori.index' : 'admin.rekap-kategori.index';
        $showRouteName = $isPimpinan ? 'pimpinan.rekap-kategori.show' : 'admin.rekap-kategori.show';
        $detailShowRouteName = $isPimpinan ? 'pimpinan.rekap.show' : 'admin.rekap.show';

        return new self(
            $isPimpinan,
            $indexRouteName,
            $showRouteName,
            $detailShowRouteName,
            route($indexRouteName),
            $request->fullUrl()
        );
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_akhir: string}|null  $activePeriod
     */
    public function backToSummaryUrl(?array $activePeriod): string
    {
        if ($activePeriod === null) {
            return $this->resetRoute;
        }

        return route($this->indexRouteName, $activePeriod);
    }
}

