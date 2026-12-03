<?php

namespace App\Http\Controllers;

use App\Models\Dataumat;
use App\Support\Birthdays;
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
            // the card shows one day at a time and fetches the other days itself (BirthdayController)
            'birthdays' => Birthdays::forDate($today, $today) + ['days' => Birthdays::days($today)],
        ]);
    }
}
