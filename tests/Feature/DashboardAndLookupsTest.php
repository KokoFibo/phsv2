<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Dataumat;
use App\Models\Group;
use App\Models\Kota;
use App\Models\Pandita;
use App\Models\User;
use App\Models\Vihara;
use App\Support\Lookups;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardAndLookupsTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $attrs): Dataumat
    {
        $vihara = Vihara::query()->first() ?? Vihara::create([
            'group_id' => Group::create(['kota_id' => Kota::create(['nama_kota' => 'K'])->id, 'nama_group' => 'G'])->id,
            'nama_vihara' => 'V',
        ]);
        $pandita = Pandita::query()->first() ?? Pandita::create(['nama_pandita' => 'P']);

        return Dataumat::create($attrs + ['vihara_id' => $vihara->id, 'pandita_id' => $pandita->id, 'status' => 'active']);
    }

    public function test_dashboard_numbers_come_from_the_database_and_ignore_deleted_members(): void
    {
        $user = User::factory()->create(['role' => Role::Admin]);
        $today = Carbon::today();

        $this->member([
            'nama_umat' => 'Lahir Hari Ini', 'gender' => 'male',
            'tgl_lahir' => $today->copy()->subYears(30)->toDateString(),
            'tgl_mohonTao' => $today->toDateString(), 'tgl_vtotal' => $today->toDateString(),
        ]);
        $this->member([
            'nama_umat' => 'Lahir Jauh', 'gender' => 'female',
            'tgl_lahir' => $today->copy()->addDays(100)->subYears(25)->toDateString(),
            'tgl_mohonTao' => $today->copy()->subYear()->toDateString(),
        ]);
        $this->member([
            'nama_umat' => 'Terhapus', 'gender' => 'male',
            'tgl_lahir' => $today->copy()->subYears(40)->toDateString(),
        ])->delete();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('stats.total', 2)
            ->where('stats.this_year', 1)
            ->where('stats.last_year', 1)
            ->where('stats.vegetarian_pct', 50)
            ->where('gender.male', 1)
            ->where('gender.female', 1)
            ->where('birthdays.total', 1) // today only; the deleted member does not count
            ->where('birthdays.in_days', 0)
            ->where('birthdays.items.0.nama_umat', 'Lahir Hari Ini')
            ->where('birthdays.items.0.turns', 30)
            ->has('birthdays.days', 5)
            ->where('birthdays.days.0.count', 1));
    }

    public function test_dashboard_works_with_an_empty_database(): void
    {
        $user = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('stats.total', 0)
            ->where('stats.growth', null)
            ->where('stats.vegetarian_pct', 0)
            ->where('birthdays.total', 0)
            ->has('birthdays.items', 0)
            ->has('birthdays.days', 5));
    }

    public function test_cached_hierarchy_is_refreshed_when_master_data_changes(): void
    {
        $alpha = Kota::create(['nama_kota' => 'Alpha']);
        $this->assertSame(['Alpha'], array_column(Lookups::tree(), 'name')); // now cached

        Kota::create(['nama_kota' => 'Beta']);
        $this->assertSame(['Alpha', 'Beta'], array_column(Lookups::tree(), 'name'));

        $alpha->delete();
        $this->assertSame(['Beta'], array_column(Lookups::tree(), 'name'));

        Pandita::create(['nama_pandita' => 'Satu']);
        $this->assertSame(['Satu'], array_column(Lookups::panditas(), 'name'));
        Pandita::create(['nama_pandita' => 'Dua']);
        $this->assertCount(2, Lookups::panditas());
    }

    public function test_cached_years_are_refreshed_when_members_change(): void
    {
        $this->assertSame([], Lookups::years());

        $a = $this->member(['nama_umat' => 'A', 'tgl_mohonTao' => '2022-02-02']);
        $this->member(['nama_umat' => 'B', 'tgl_mohonTao' => '2024-05-01']);
        $this->assertSame([2024, 2022], Lookups::years());

        $a->delete();
        $this->assertSame([2024], Lookups::years());
    }
}
