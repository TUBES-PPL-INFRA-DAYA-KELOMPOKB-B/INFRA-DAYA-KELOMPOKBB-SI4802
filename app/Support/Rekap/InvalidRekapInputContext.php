<?php

namespace App\Support\Rekap;

use Illuminate\Http\Request;

/**
 * Parameter Object untuk merender respons input tidak valid (HTTP 422) pada RekapController.
 */
final readonly class InvalidRekapInputContext
{
    /**
     * @param  array<string, string>  $validationErrors
     */
    public function __construct(
        public Request $request,
        public array $validationErrors,
        public RekapFilterInput $filterInput,
        public RekapRouteContext $routeContext,
    ) {}
}
