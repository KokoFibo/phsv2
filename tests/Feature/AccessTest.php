<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Dataumat;
use App\Models\Group;
use App\Models\Kota;
use App\Models\Pandita;
use App\Models\User;
use App\Models\Vihara;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_owner_can_sign_in(): void
    {
        $this->seed(UserSeeder::class);

        $this->post('/login', ['email' => 'kokonacci@gmail.com', 'password' => '12345678'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_every_response_tells_crawlers_not_to_index(): void
    {
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai')->assertHeader('TDM-Reservation', '1');
        $this->get('/dashboard')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai'); // even the redirect
        $this->get('/does-not-exist')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai');
    }

    public function test_guests_are_sent_to_login_and_cannot_register(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        User::factory()->create(['email' => 'x@example.com', 'password' => 'secret123', 'role' => Role::Inactive]);

        $this->post('/login', ['email' => 'x@example.com', 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_data_entry_role_cannot_open_user_management(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/users')->assertForbidden();
        $this->actingAs($admin)->get('/import')->assertForbidden();
        $this->actingAs($admin)->get('/guide')->assertOk();
    }

    public function test_import_is_developer_only(): void
    {
        $super = User::factory()->create(['role' => Role::SuperAdmin]);
        $dev = User::factory()->create(['role' => Role::Developer]);

        $this->actingAs($super)->get('/users')->assertOk();
        $this->actingAs($super)->get('/import')->assertForbidden();
        $this->actingAs($dev)->get('/import')->assertOk();
    }

    public function test_administrator_cannot_see_or_change_developer_accounts(): void
    {
        $super = User::factory()->create(['role' => Role::SuperAdmin]);
        $dev = User::factory()->create(['role' => Role::Developer, 'email' => 'dev-account@example.com']);

        $this->actingAs($super)->get('/users')->assertOk()->assertDontSee('dev-account@example.com');
        $this->actingAs($super)->put("/users/{$dev->id}", ['name' => 'X', 'email' => 'dev-account@example.com', 'role' => Role::Admin->value])->assertNotFound();
        $this->actingAs($super)->delete("/users/{$dev->id}")->assertNotFound();
        $this->actingAs($super)->post("/users/{$dev->id}/send-reset")->assertNotFound();
        $this->assertSame(Role::Developer, $dev->fresh()->role);
    }

    public function test_the_last_developer_cannot_be_deleted(): void
    {
        $dev = User::factory()->create(['role' => Role::Developer]);
        $other = User::factory()->create(['role' => Role::Developer]);

        $this->actingAs($dev)->delete("/users/{$other->id}")->assertRedirect(); // two developers: allowed
        $this->assertDatabaseMissing('users', ['id' => $other->id]);
        $this->actingAs($dev)->delete("/users/{$dev->id}")->assertForbidden();   // never yourself
    }

    public function test_deleted_members_go_to_the_archive_and_can_be_restored(): void
    {
        $super = User::factory()->create(['role' => Role::SuperAdmin]);
        $vihara = Vihara::create(['group_id' => Group::create(['kota_id' => Kota::create(['nama_kota' => 'K'])->id, 'nama_group' => 'G'])->id, 'nama_vihara' => 'V']);
        $member = Dataumat::create(['vihara_id' => $vihara->id, 'pandita_id' => Pandita::create(['nama_pandita' => 'P'])->id, 'nama_umat' => 'Budi Archive', 'gender' => 'male', 'status' => 'active']);

        $this->actingAs($super)->delete("/members/{$member->id}")->assertRedirect();
        $this->assertSoftDeleted('dataumats', ['id' => $member->id]);
        $this->assertSame($super->id, (int) Dataumat::onlyTrashed()->find($member->id)->deleted_by);

        $this->actingAs($super)->get('/members/archive')->assertOk()->assertSee('Budi Archive');
        $this->actingAs($super)->post("/members/{$member->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted('dataumats', ['id' => $member->id]);
    }

    public function test_archive_is_closed_to_data_entry_and_purge_is_developer_only(): void
    {
        $entry = User::factory()->create(['role' => Role::Admin]);
        $super = User::factory()->create(['role' => Role::SuperAdmin]);

        $this->actingAs($entry)->get('/members/archive')->assertForbidden();
        $this->actingAs($super)->delete('/members/1/purge')->assertForbidden();
    }

    public function test_only_a_developer_can_create_a_developer(): void
    {
        $super = User::factory()->create(['role' => Role::SuperAdmin]);
        $dev = User::factory()->create(['role' => Role::Developer]);
        $payload = ['name' => 'New', 'email' => 'new@example.com', 'role' => Role::Developer->value, 'invite' => false, 'password' => 'secret123'];

        $this->actingAs($super)->post('/users', $payload)->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);

        $this->actingAs($dev)->post('/users', $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => Role::Developer->value]);
    }
}
