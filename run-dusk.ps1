param(
    [Parameter(Mandatory=$false)]
    [ValidateSet("10", "11", "12", "all")]
    [string]$pbi = "10"
)

Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "  INFRA-DAYA: MENJALANKAN DUSK BROWSER (SLOW-MO)     " -ForegroundColor Yellow
Write-Host "=====================================================" -ForegroundColor Cyan

switch ($pbi) {
    "10" {
        Write-Host "Menjalankan Test Case PBI-10 (CRUD Kategori Kerusakan)..." -ForegroundColor Green
        php artisan dusk tests/Browser/PBI_10 --browse
    }
    "11" {
        Write-Host "Menjalankan Test Case PBI-11 (Tingkat Keparahan Default)..." -ForegroundColor Green
        php artisan dusk tests/Browser/PBI_11 --browse
    }
    "12" {
        Write-Host "Menjalankan Test Case PBI-12 (Filter Jenis Kategori)..." -ForegroundColor Green
        php artisan dusk tests/Browser/PBI_12 --browse
    }
    "all" {
        Write-Host "Menjalankan Semua PBI (10, 11, dan 12)..." -ForegroundColor Green
        php artisan dusk tests/Browser/PBI_10 tests/Browser/PBI_11 tests/Browser/PBI_12 --browse
    }
}
