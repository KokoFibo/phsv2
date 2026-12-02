<?php

namespace App\Http\Controllers;

use App\Models\Dataumat;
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

        $total = Dataumat::count();

        // New members are counted by the date of Tao request (data-entry date is meaningless after an import).
        $monthly = [];
        foreach ([$year, $year - 1] as $y) {
            $counts = Dataumat::query()
                ->whereBetween('tgl_mohonTao', ["$y-01-01", "$y-12-31"])
                ->pluck('tgl_mohonTao')
                ->countBy(fn ($d) => (int) $d->month);
            $monthly[$y] = collect(range(1, 12))->map(fn ($m) => (int) ($counts[$m] ?? 0))->all();
        }
        $thisYear = array_sum($monthly[$year]);
        $lastYear = array_sum($monthly[$year - 1]);

        $vegetarians = Dataumat::whereNotNull('tgl_vtotal')->count();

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

        // upcoming birthdays within 30 days
        $today = $now->startOfDay();
        $birthdays = [];
        foreach (Dataumat::query()->where('status', 'active')->whereNotNull('tgl_lahir')->select('id', 'nama_umat', 'mandarin', 'hp', 'tgl_lahir')->cursor() as $m) {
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

        return Inertia::render('Dashboard', [
            'years' => ['current' => $year, 'previous' => $year - 1],
            'stats' => [
                'total' => $total,
                'this_month' => $monthly[$year][$now->month - 1],
                'this_year' => $thisYear,
                'last_year' => $lastYear,
                'growth' => $lastYear > 0 ? (int) round(($thisYear - $lastYear) / $lastYear * 100) : null,
                'vegetarian_pct' => $total > 0 ? (int) round($vegetarians / $total * 100) : 0,
                'sd3h_pending' => Dataumat::where('status', 'active')->whereNull('tgl_sd3h')->count(),
            ],
            'monthly' => ['current' => $monthly[$year], 'previous' => $monthly[$year - 1]],
            'byCity' => $byCity,
            'gender' => [
                'male' => Dataumat::where('gender', 'male')->count(),
                'female' => Dataumat::where('gender', 'female')->count(),
            ],
            'recent' => Dataumat::query()->with('vihara')->latest('id')->limit(6)->get()
                ->map(fn ($m) => ['id' => $m->id, 'nama_umat' => $m->nama_umat, 'mandarin' => $m->mandarin,
                    'vihara' => $m->vihara?->nama_vihara, 'created_at' => $m->created_at?->toDateString()])->all(),
            'birthdays' => array_slice($birthdays, 0, 8),
        ]);
    }
}
