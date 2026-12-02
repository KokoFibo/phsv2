<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

class Paginated
{
    /** Turn a paginator into { data, meta } with each item passed through $map. */
    public static function from(LengthAwarePaginator $p, callable $map): array
    {
        return [
            'data' => $p->getCollection()->map($map)->values()->all(),
            'meta' => [
                'total' => $p->total(),
                'per_page' => $p->perPage(),
                'current_page' => $p->currentPage(),
                'last_page' => $p->lastPage(),
                'from' => $p->firstItem(),
                'to' => $p->lastItem(),
            ],
        ];
    }

    public static function perPage(?int $requested, array $allowed = [5, 10, 25, 50, 100], int $default = 10): int
    {
        return in_array($requested, $allowed, true) ? $requested : $default;
    }
}
