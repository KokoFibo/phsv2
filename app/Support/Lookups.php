<?php

namespace App\Support;

use App\Models\Dataumat;
use App\Services\Hierarchy;
use Illuminate\Support\Facades\Cache;

/**
 * Data that every list/form page needs but that rarely changes (city → group → vihara tree, pandita
 * list, years of Tao requests). It is cached and cleared automatically when the source data changes
 * (model events on Kota/Group/Vihara/Pandita/Dataumat, and after every import).
 */
class Lookups
{
    private const TREE = 'lookups.tree';
    private const PANDITAS = 'lookups.panditas';
    private const YEARS = 'lookups.years';
    private const TTL = 3600; // safety net only; changes clear the cache immediately

    /** @return list<array<string,mixed>> */
    public static function tree(): array
    {
        return Cache::remember(self::TREE, self::TTL, fn () => Hierarchy::tree());
    }

    /** @return list<array{id:int,name:string}> */
    public static function panditas(): array
    {
        return Cache::remember(self::PANDITAS, self::TTL, fn () => Hierarchy::panditas());
    }

    /** Years (newest first) in which at least one member requested Tao. @return list<int> */
    public static function years(): array
    {
        return Cache::remember(self::YEARS, self::TTL, function () {
            $year = Sql::year('tgl_mohonTao');

            return Dataumat::query()
                ->whereNotNull('tgl_mohonTao')
                ->selectRaw("DISTINCT {$year} as y")
                ->orderByDesc('y')
                ->pluck('y')
                ->map(fn ($y) => (int) $y)
                ->all();
        });
    }

    public static function forgetHierarchy(): void
    {
        Cache::forget(self::TREE);
        Cache::forget(self::PANDITAS);
    }

    public static function forgetYears(): void
    {
        Cache::forget(self::YEARS);
    }

    public static function forgetAll(): void
    {
        self::forgetHierarchy();
        self::forgetYears();
    }
}
