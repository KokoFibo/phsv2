<?php

namespace App\Support;

use App\Models\Dataumat;
use Carbon\CarbonImmutable;

/**
 * Birthdays of active members, one calendar day at a time (the dashboard card browses today … today + WINDOW days).
 *
 * The database narrows the table down by month-day (the year of birth is ignored) and paginates, so only the
 * handful of rows that are actually shown are ever loaded into PHP.
 */
class Birthdays
{
    /** How many days after today can be browsed. */
    public const WINDOW = 4; // today + 4 = the 5 tabs of the dashboard card

    public const PER_PAGE = 5;

    /** The requested date if it is a real Y-m-d date inside [today, today + WINDOW]; otherwise today. */
    public static function clampDate(mixed $value, CarbonImmutable $today): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
            // 2026-02-31 would silently roll over to March: reject anything that does not round-trip
            if ($date && $date->format('Y-m-d') === $value && $date->gte($today) && $date->lte($today->addDays(self::WINDOW))) {
                return $date;
            }
        }

        return $today;
    }

    /**
     * One page of the members whose birthday falls on $date.
     *
     * @return array{date:string,in_days:int,page:int,per_page:int,total:int,last_page:int,items:list<array<string,mixed>>}
     */
    public static function forDate(CarbonImmutable $date, CarbonImmutable $today, int $page = 1): array
    {
        $keys = self::monthDayKeys($date);

        $query = fn (int $p) => Dataumat::query()
            ->where('status', 'active')
            ->whereNotNull('tgl_lahir')
            ->whereRaw(self::monthDayIn($keys), $keys)
            ->select('id', 'nama_umat', 'mandarin', 'hp', 'tgl_lahir')
            ->orderBy('nama_umat')->orderBy('id')
            ->paginate(self::PER_PAGE, ['*'], 'page', $p);

        $paginator = $query(max(1, $page));
        if ($paginator->currentPage() > $paginator->lastPage() && $paginator->lastPage() > 0) {
            $paginator = $query($paginator->lastPage()); // asked for a page that no longer exists
        }

        return [
            'date' => $date->toDateString(),
            'in_days' => (int) $today->diffInDays($date),
            'page' => $paginator->currentPage(),
            'per_page' => self::PER_PAGE,
            'total' => $paginator->total(),
            'last_page' => max(1, $paginator->lastPage()),
            'items' => $paginator->getCollection()->map(fn (Dataumat $m) => [
                'id' => $m->id,
                'nama_umat' => $m->nama_umat,
                'mandarin' => $m->mandarin,
                'hp' => $m->hp,
                'turns' => $date->year - CarbonImmutable::parse($m->tgl_lahir)->year,
            ])->values()->all(),
        ];
    }

    /**
     * Number of birthdays on each of the days today … today + WINDOW, in one grouped query.
     *
     * @return list<array{date:string,count:int}>
     */
    public static function days(CarbonImmutable $today): array
    {
        $dates = [];
        $keys = [];
        for ($i = 0; $i <= self::WINDOW; $i++) {
            $dates[] = $d = $today->addDays($i);
            array_push($keys, ...self::monthDayKeys($d));
        }
        $keys = array_values(array_unique($keys));

        $counts = Dataumat::query()
            ->where('status', 'active')
            ->whereNotNull('tgl_lahir')
            ->whereRaw(self::monthDayIn($keys), $keys)
            ->selectRaw(Sql::monthDay('tgl_lahir').' as md, count(*) as c')
            ->groupBy('md')
            ->pluck('c', 'md');

        return array_map(function (CarbonImmutable $d) use ($counts) {
            $count = (int) ($counts[$d->format('m-d')] ?? 0);
            if ($d->format('m-d') === '03-01' && ! $d->isLeapYear()) {
                $count += (int) ($counts['02-29'] ?? 0); // 29 Feb births are celebrated on 1 March in common years
            }

            return ['date' => $d->toDateString(), 'count' => $count];
        }, $dates);
    }

    /** @return list<string> month-day keys ("MM-DD") whose members have their birthday on $date */
    private static function monthDayKeys(CarbonImmutable $date): array
    {
        $keys = [$date->format('m-d')];
        if ($keys[0] === '03-01' && ! $date->isLeapYear()) {
            $keys[] = '02-29';
        }

        return $keys;
    }

    private static function monthDayIn(array $keys): string
    {
        return Sql::monthDay('tgl_lahir').' in ('.implode(',', array_fill(0, count($keys), '?')).')';
    }
}
