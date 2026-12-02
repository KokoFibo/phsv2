<?php

namespace App\Http\Controllers;

use App\Models\Dataumat;
use App\Support\Sql;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $now = CarbonImmutable::now();
        $year = $now->year;
        $today = $now->startOfDay();

        // 1 query for every counter (instead of one COUNT query each). Soft-deleted members are excluded.
        $agg = DB::table('dataumats')
            ->whereNull('deleted_at')
            ->selectRaw("count(*) as total,
                sum(case when tgl_vtotal is not null then 1 else 0 end) as vegetarians,
                sum(case when status = 'active' and tgl_sd3h is null then 1 else 0 end) as sd3h_pending,
                sum(case when gender = 'male' then 1 else 0 end) as male,
                sum(case when gender = 'female' then 1 else 0 end) as female")
            ->first();

        $total = (int) $agg->total;

        // New members per month, this year vs last year, counted by the date of Tao request
        // (data-entry date is meaningless after an import). Grouped in SQL: no rows are loaded into PHP.
        $monthly = [$year => array_fill(0, 12, 0), $year - 1 => array_fill(0, 12, 0)];
        $rows = DB::table('dataumats')
            ->whereNull('deleted_at')
            ->whereBetween('tgl_mohonTao', [($year - 1).'-01-01', "$year-12-31"])
            ->selectRaw(Sql::year('tgl_mohonTao').' as y, '.Sql::month('tgl_mohonTao').' as m, count(*) as c')
            ->groupBy('y', 'm')
            ->get();
        foreach ($rows as $r) {
            $monthly[(int) $r->y][(int) $r->m - 1] = (int) $r->c;
        }
        $thisYear = array_sum($monthly[$year]);
        $lastYear = array_sum($monthly[$year - 1]);

        $byCity = DB::table('dataumats as d')
            ->whereNull('d.deleted_at')
            ->join('viharas as v', 'v.id', '=', 'd.vihara_id')
            ->join('groups as g', 'g.id', '=', 'v.group_id')
            ->join('kotas as k', 'k.id', '=', 'g.kota_id')
            ->selectRaw('k.nama_kota as name, count(*) as total')
            ->groupBy('k.id', 'k.nama_kota')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'total' => (int) $r->total])
            ->all();

        $birthdays = $this->upcomingBirthdays($today);

        return Inertia::render('Dashboard', [
            'years' => ['current' => $year, 'previous' => $year - 1],
            'stats' => [
                'total' => $total,
                'this_month' => $monthly[$year][$now->month - 1],
                'this_year' => $thisYear,
                'last_year' => $lastYear,
                'growth' => $lastYear > 0 ? (int) round(($thisYear - $lastYear) / $lastYear * 100) : null,
                'vegetarian_pct' => $total > 0 ? (int) round(((int) $agg->vegetarians) / $total * 100) : 0,
                'sd3h_pending' => (int) $agg->sd3h_pending,
            ],
            'monthly' => ['current' => $monthly[$year], 'previous' => $monthly[$year - 1]],
            'byCity' => $byCity,
            'gender' => [
                'male' => (int) $agg->male,
                'female' => (int) $agg->female,
            ],
            'recent' => Dataumat::query()->with('vihara')->latest('id')->limit(6)->get()
                ->map(fn ($m) => ['id' => $m->id, 'nama_umat' => $m->nama_umat, 'mandarin' => $m->mandarin,
                    'vihara' => $m->vihara?->nama_vihara, 'created_at' => $m->created_at?->toDateString()])->all(),
            'birthdays' => array_slice($birthdays, 0, 8),
        ]);
    }

    /**
     * Active members whose birthday falls within the next 30 days. The database narrows the table down to
     * the (few) members whose month-day matches the window; only those rows are loaded and measured.
     *
     * @return list<array<string,mixed>>
     */
    private function upcomingBirthdays(CarbonImmutable $today): array
    {
        $window = [];
        for ($i = 0; $i <= 30; $i++) {
            $window[] = $today->addDays($i)->format('m-d');
        }
        // A 29 February birthday is celebrated on 1 March in non-leap years (same rule as setYear() below).
        if (in_array('03-01', $window, true) && ! in_array('02-29', $window, true)) {
            $window[] = '02-29';
        }

        $candidates = Dataumat::query()
            ->where('status', 'active')
            ->whereNotNull('tgl_lahir')
            ->whereRaw(Sql::monthDay('tgl_lahir').' in ('.implode(',', array_fill(0, count($window), '?')).')', $window)
            ->select('id', 'nama_umat', 'mandarin', 'hp', 'tgl_lahir')
            ->get();

        $birthdays = [];
        foreach ($candidates as $m) {
            $dob = CarbonImmutable::parse($m->tgl_lahir);
            $next = $dob->setYear($today->year);
            if ($next->lt($today)) {
                $next = $next->addYear();
            }
            $in = (int) $today->diffInDays($next);
            if ($in <= 30) {
                $birthdays[] = ['id' => $m->id, 'nama_umat' => $m->nama_umat, 'mandarin' => $m->mandarin, 'hp' => $m->hp,
                    'next_birthday' => $next->toDateString(), 'turns' => $next->year - $dob->year, 'in_days' => $in];
            }
        }
        usort($birthdays, fn ($a, $b) => $a['in_days'] <=> $b['in_days']);

        return $birthdays;
    }
}
