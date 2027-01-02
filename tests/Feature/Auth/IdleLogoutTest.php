<?php

namespace Tests\Feature\Auth;

use App\Filament\Auth\Login;
use App\Models\User;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IdleLogoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
        $this->user = User::factory()->withRole(RoleName::Administrator->value)->create(['password' => 'Right-Password-1']);
    }

    public function test_staff_are_signed_out_after_five_idle_minutes(): void
    {
        $this->actingAs($this->user)->get('/admin')->assertOk();
        $this->travel(4)->minutes();
        $this->get('/admin')->assertOk();

        $this->travel(6)->minutes();
        $this->get('/admin')->assertRedirect(Filament::getLoginUrl());
        $this->assertGuest();
    }

    public function test_activity_counts_and_background_checks_do_not(): void
    {
        $this->actingAs($this->user)->get('/admin')->assertOk();

        foreach (range(1, 3) as $i) {
            $this->travel(3)->minutes();
            $this->post('/admin/still-here')->assertNoContent();
        }

        $this->travel(3)->minutes();
        $this->get('/admin', ['X-Livewire' => 'true'])->assertOk();
        $this->travel(3)->minutes();
        $this->post('/admin/still-here')->assertRedirect(Filament::getLoginUrl());
        $this->assertGuest();
    }

    public function test_there_is_no_remember_me_even_if_one_is_sent(): void
    {
        $this->get('/admin/login')->assertOk()->assertDontSee('Remember me');

        Livewire::test(Login::class)
            ->fillForm(['email' => $this->user->email, 'password' => 'Right-Password-1'])
            ->set('data.remember', true)
            ->call('authenticate');

        $this->assertAuthenticatedAs($this->user);
        $names = array_map(fn ($cookie) => $cookie->getName(), app('cookie')->getQueuedCookies());
        $this->assertSame([], preg_grep('/^remember_/', $names));
    }

    public function test_signed_out_pages_carry_no_timer(): void
    {
        $this->get('/admin/login')->assertDontSee('mi-idle');
        $this->actingAs($this->user)->get('/admin')->assertSee('mi-idle', false);
    }
}
