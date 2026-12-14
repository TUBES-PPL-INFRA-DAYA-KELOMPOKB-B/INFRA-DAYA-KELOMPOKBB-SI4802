<?php

namespace App\Data;

use Illuminate\Http\Request;

abstract class BaseFilterData
{
    protected const QUERY_MAP = [];

    protected const DEFAULT_PER_PAGE = 15;

    public static function fromRequest(Request $request, ?int $perPage = null): static
    {
        $attributes = ['perPage' => $perPage ?? static::DEFAULT_PER_PAGE];

        foreach (static::QUERY_MAP as $property => $queryKey) {
            $attributes[$property] = $request->query($queryKey);
        }

        return new static($attributes);
    }

    protected static function optionalInt(array $filters, string $key): ?int
    {
        $value = $filters[$key] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
