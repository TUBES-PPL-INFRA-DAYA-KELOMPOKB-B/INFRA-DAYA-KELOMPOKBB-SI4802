<?php

namespace App\Data;

class UserLogFilter extends BaseFilterData
{
    protected const DEFAULT_PER_PAGE = 15;

    protected const QUERY_MAP = [
        'action' => 'action',
        'startDate' => 'start_date',
        'endDate' => 'end_date',
        'search' => 'search',
    ];

    public readonly ?string $action;

    public readonly ?int $userId;

    public readonly ?string $startDate;

    public readonly ?string $endDate;

    public readonly ?string $search;

    public readonly int $perPage;

    public function __construct(array $filters = [])
    {
        $this->action = $filters['action'] ?? null;
        $this->userId = self::optionalInt($filters, 'userId');
        $this->startDate = $filters['startDate'] ?? null;
        $this->endDate = $filters['endDate'] ?? null;
        $this->search = $filters['search'] ?? null;
        $this->perPage = (int) ($filters['perPage'] ?? self::DEFAULT_PER_PAGE);
    }

    public static function fromArray(array $filters = []): self
    {
        return new self($filters);
    }

    public function toViewData(): array
    {
        return [
            'action' => $this->action,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'search' => $this->search,
        ];
    }
}
