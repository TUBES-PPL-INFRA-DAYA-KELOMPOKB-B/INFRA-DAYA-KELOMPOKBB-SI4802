<?php

namespace App\Data;

use Illuminate\Http\Request;

class UserLogFilter
{
    public readonly ?string $action;

    public readonly ?int $userId;

    public readonly ?string $startDate;

    public readonly ?string $endDate;

    public readonly ?string $search;

    public readonly int $perPage;

    public function __construct(array $filters = [])
    {
        $this->action = $filters['action'] ?? null;
        $this->userId = isset($filters['userId']) ? (int) $filters['userId'] : null;
        $this->startDate = $filters['startDate'] ?? null;
        $this->endDate = $filters['endDate'] ?? null;
        $this->search = $filters['search'] ?? null;
        $this->perPage = (int) ($filters['perPage'] ?? 15);
    }

    public static function fromArray(array $filters = []): self
    {
        return new self($filters);
    }

    public static function fromRequest(Request $request, int $perPage = 15): self
    {
        return new self([
            'action' => $request->query('action'),
            'startDate' => $request->query('start_date'),
            'endDate' => $request->query('end_date'),
            'search' => $request->query('search'),
            'perPage' => $perPage,
        ]);
    }
}
