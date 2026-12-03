<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Dataumat;
use App\Models\Group;
use App\Models\Kota;
use App\Models\Pandita;
use App\Models\User;
use App\Models\Vihara;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BirthdayFeedTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name, string $born, string $status = 'active'): Dataumat
    {
        $vihara = Vihara::query()->first() ?? Vihara::create([
            'group_id' => Group::create(['kota_id' => Kota::create(['nama_kota' => 'K'])->id, 'nama_group' => 'G'])->id,
            'nama_vihara' => 'V',
        ]);
        $pandita = Pandita::query()->first() ?? Pandita::create(['nama_pandita' => 'P']);

        return Dataumat::create([
            'vihara_id' => $vihara->id, 'pandita_id' => $pandita->id,
            'nama_umat' => $name, 'gender' => 'male', 'status' => $status, 'tgl_lahir' => $born,
        ]);
    }

    private function user(): User
    {
        return User::factory()->create(['role' => Role::Admin]);
    }

    public function test_it_pages_through_one_day_in_name_order(): void
    {
        $today = Carbon::today();
        foreach (range(1, 7) as $i) {
            $this->member("Budi $i", $today->copy()->subYears(20 + $i)->toDateString());
        }
        $this->member('Besok', $today->copy()->addDay()->subYears(30)->toDateString());

        $this->actingAs($this->user())
            ->getJson('/dashboard/birthdays?date='.$today->toDateString().'&page=2')
            ->assertOk()
            ->assertJson(['page' => 2, 'last_page' => 2, 'total' => 7, 'in_days' => 0, 'per_page' => 5])
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.nama_umat', 'Budi 6')
            ->assertJsonPath('items.1.nama_umat', 'Budi 7');
    }

    public function test_it_can_show_another_day_and_works_out_the_age(): void
    {
        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();
        $this->member('Besok', $tomorrow->copy()->subYears(30)->toDateString());
        $this->member('Hari ini', $today->copy()->subYears(40)->toDateString());

        $this->actingAs($this->user())
            ->getJson('/dashboard/birthdays?date='.$tomorrow->toDateString())
            ->assertOk()
            ->assertJson(['date' => $tomorrow->toDateString(), 'in_days' => 1, 'total' => 1])
            ->assertJsonPath('items.0.nama_umat', 'Besok')
            ->assertJsonPath('items.0.turns', 30);
    }

    public function test_only_active_members_are_listed(): void
    {
        $today = Carbon::today();
        $this->member('Aktif', $today->copy()->subYears(30)->toDateString());
        $this->member('Pindah', $today->copy()->subYears(31)->toDateString(), 'moved');
        $this->member('Almarhum', $today->copy()->subYears(32)->toDateString(), 'deceased');

        $this->actingAs($this->user())
            ->getJson('/dashboard/birthdays?date='.$today->toDateString())
            ->assertJson(['total' => 1])
            ->assertJsonPath('items.0.nama_umat', 'Aktif');
    }

    public function test_dates_outside_the_window_or_invalid_fall_back_to_today(): void
    {
        $today = Carbon::today();
        $user = $this->user();

        foreach ([
            $today->copy()->addDays(5)->toDateString(),  // one day too far
            $today->copy()->subDay()->toDateString(),    // in the past
            'not-a-date',
            $today->format('Y').'-02-31',                // does not exist
        ] as $bad) {
            $this->actingAs($user)->getJson('/dashboard/birthdays?date='.$bad)
                ->assertOk()
                ->assertJson(['date' => $today->toDateString(), 'in_days' => 0]);
        }

        // the last day of the window is still allowed
        $last = $today->copy()->addDays(4)->toDateString();
        $this->actingAs($user)->getJson('/dashboard/birthdays?date='.$last)->assertJson(['date' => $last, 'in_days' => 4]);
    }

    public function test_a_page_that_does_not_exist_falls_back_to_the_last_page(): void
    {
        $today = Carbon::today();
        foreach (range(1, 6) as $i) {
            $this->member("Budi $i", $today->copy()->subYears(20 + $i)->toDateString());
        }

        $this->actingAs($this->user())
            ->getJson('/dashboard/birthdays?date='.$today->toDateString().'&page=99')
            ->assertJson(['page' => 2, 'last_page' => 2, 'total' => 6])
            ->assertJsonCount(1, 'items');
    }

    public function test_an_empty_day_is_a_normal_response(): void
    {
        $this->actingAs($this->user())
            ->getJson('/dashboard/birthdays')
            ->assertOk()
            ->assertJson(['total' => 0, 'page' => 1, 'last_page' => 1, 'items' => []]);
    }

    public function test_guests_cannot_read_the_feed(): void
    {
        $this->get('/dashboard/birthdays')->assertRedirect();
        $this->assertGuest();
    }

    public function test_the_day_strip_counts_every_day_of_the_window(): void
    {
        $today = Carbon::today();
        $this->member('A', $today->copy()->subYears(30)->toDateString());
        $this->member('B', $today->copy()->addDays(2)->subYears(25)->toDateString());
        $this->member('C', $today->copy()->addDays(2)->subYears(26)->toDateString());
        $this->member('Jauh', $today->copy()->addDays(40)->subYears(26)->toDateString()); // outside the window

        $this->actingAs($this->user())->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('birthdays.days', 5)
            ->where('birthdays.days.0.date', $today->toDateString())
            ->where('birthdays.days.0.count', 1)
            ->where('birthdays.days.1.count', 0)
            ->where('birthdays.days.2.count', 2)
            ->where('birthdays.days.4.date', $today->copy()->addDays(4)->toDateString()));
    }

    public function test_a_29_february_birthday_is_celebrated_on_1_march_in_a_common_year(): void
    {
        $this->travelTo(Carbon::create(2027, 2, 27, 10)); // 2027 is not a leap year
        $this->member('Kabisat', '2000-02-29');
        $user = $this->user();

        $this->actingAs($user)->getJson('/dashboard/birthdays?date=2027-03-01')
            ->assertJson(['total' => 1, 'in_days' => 2])
            ->assertJsonPath('items.0.turns', 27);
        $this->actingAs($user)->getJson('/dashboard/birthdays?date=2027-02-28')->assertJson(['total' => 0]);

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('birthdays.days.2.date', '2027-03-01')
            ->where('birthdays.days.2.count', 1));
    }
}
