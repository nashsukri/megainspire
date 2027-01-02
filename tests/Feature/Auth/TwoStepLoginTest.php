<?php

namespace Tests\Feature\Auth;

use App\Filament\Auth\Login;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Identity\Actions\ResetTwoStepLogin;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TwoStepLoginTest extends TestCase
{
    use RefreshDatabase;

    private const SET_UP = '/admin/multi-factor-authentication/set-up';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    private function superAdmin(bool $ready = true): User
    {
        $factory = User::factory()->withRole(RoleName::SuperAdmin->value);

        return ($ready ? $factory : $factory->withoutTwoStepLogin())->create();
    }

    private function signIn(User $user): Testable
    {
        return Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'password'])->call('authenticate');
    }

    private function codeFor(User $user): string
    {
        return AppAuthentication::make()->getCurrentCode($user);
    }

    public function test_super_admin_must_set_it_up_before_opening_anything(): void
    {
        Storage::fake('local');
        $owner = $this->superAdmin(ready: false);
        Storage::disk('local')->put('expenses/receipts/a.jpg', 'x');
        $expense = Expense::factory()->for($owner)->create(['receipt_path' => 'expenses/receipts/a.jpg']);
        $this->actingAs($owner);

        foreach (['/admin', '/admin/expenses', '/admin/users', '/admin/profile', "/admin/files/expense-receipts/{$expense->id}"] as $url) {
            $this->get($url)->assertRedirect(self::SET_UP);
        }
        $this->get(self::SET_UP)->assertOk();

        $owner->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        $this->get('/admin/expenses')->assertOk();
        $this->get("/admin/files/expense-receipts/{$expense->id}")->assertOk();
    }

    public function test_other_staff_may_use_it_but_do_not_have_to(): void
    {
        $staff = User::factory()->withRole(RoleName::Administrator->value)->create();
        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->get('/admin/profile')->assertOk()->assertSee('Authenticator app');
    }

    public function test_password_alone_does_not_sign_in(): void
    {
        $owner = $this->superAdmin();

        $login = $this->signIn($owner);
        $this->assertGuest();

        $login->fillForm(['app' => ['code' => '000000']], 'multiFactorChallengeForm')->call('authenticate')
            ->assertHasErrors('data.multiFactor.app.code')->assertSet('data.multiFactor.app.code', null);
        $this->assertGuest();

        // Neither a code nor a recovery code.
        $login->call('authenticate')->assertHasErrors('data.multiFactor.app.code');
        $login->fillForm(['app' => ['useRecoveryCode' => true, 'recoveryCode' => '']], 'multiFactorChallengeForm')->call('authenticate')
            ->assertHasErrors('data.multiFactor.app.code');
        $this->assertGuest();

        $login->fillForm(['app' => ['code' => $this->codeFor($owner)]], 'multiFactorChallengeForm')->call('authenticate')
            ->assertHasNoFormErrors([], 'multiFactorChallengeForm');
        $this->assertAuthenticatedAs($owner);
    }

    public function test_code_works_once_and_guesses_are_limited(): void
    {
        $owner = $this->superAdmin();
        $code = $this->codeFor($owner);
        $this->signIn($owner)->fillForm(['app' => ['code' => $code]], 'multiFactorChallengeForm')->call('authenticate');
        $this->assertAuthenticated();
        auth()->logout();

        $login = $this->signIn($owner);
        $login->fillForm(['app' => ['code' => $code]], 'multiFactorChallengeForm')->call('authenticate');
        $this->assertGuest();

        for ($i = 0; $i < 6; $i++) {
            $login->fillForm(['app' => ['code' => '000000']], 'multiFactorChallengeForm')->call('authenticate');
        }
        $this->travel(5)->seconds();
        $login->fillForm(['app' => ['code' => $this->codeFor($owner)]], 'multiFactorChallengeForm')->call('authenticate');
        $this->assertGuest();
    }

    public function test_recovery_code_signs_in_once(): void
    {
        $owner = $this->superAdmin();
        AppAuthentication::make()->saveRecoveryCodes($owner, ['first-code', 'second-code']);

        foreach ([true, false] as $works) {
            $this->signIn($owner)->fillForm(['app' => ['useRecoveryCode' => true, 'recoveryCode' => 'first-code']], 'multiFactorChallengeForm')
                ->call('authenticate');
            $works ? $this->assertAuthenticatedAs($owner) : $this->assertGuest();
            auth()->logout();
        }
        $this->assertCount(1, $owner->fresh()->app_authentication_recovery_codes);
    }

    public function test_secrets_are_encrypted_hidden_and_only_the_change_is_logged(): void
    {
        $owner = $this->superAdmin(ready: false);
        $app = AppAuthentication::make();
        $app->saveSecret($owner, 'JBSWY3DPEHPK3PXP');
        $app->saveRecoveryCodes($owner, ['first-code']);

        $row = DB::table('users')->find($owner->id);
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $row->app_authentication_secret);
        $this->assertStringNotContainsString('app_authentication', $owner->fresh()->toJson());

        $log = AuditLog::query()->where('event', 'like', 'two_step%')->sole();
        $this->assertSame(['two_step_login_on', $owner->id, null], [$log->event, $log->auditable_id, $log->new_values]);
        $this->assertSame(0, AuditLog::query()->where('new_values', 'like', '%app_authentication%')->count());
    }

    public function test_only_a_super_admin_can_reset_it_for_another_super_admin(): void
    {
        $owner = $this->superAdmin();
        $other = $this->superAdmin();
        $this->actingAs($owner);

        Livewire::test(EditUser::class, ['record' => $owner->id])->assertActionHidden('resetTwoStepLogin');
        Livewire::test(EditUser::class, ['record' => $other->id])->callAction('resetTwoStepLogin');
        $this->assertFalse($other->fresh()->hasTwoStepLogin());
        $this->assertSame(1, AuditLog::query()->where('event', 'two_step_login_off')->where('user_id', $owner->id)->count());

        $administrator = User::factory()->withRole(RoleName::Administrator->value)->create();
        $this->expectException(AuthorizationException::class);
        app(ResetTwoStepLogin::class)->handle($owner, $administrator);
    }

    public function test_server_command_resets_a_locked_out_account(): void
    {
        $owner = $this->superAdmin();
        $this->artisan('inspireone:reset-two-step', ['email' => 'nobody@example.test'])->assertFailed();
        $this->artisan('inspireone:reset-two-step', ['email' => mb_strtoupper($owner->email)])->assertSuccessful();
        $this->assertFalse($owner->fresh()->hasTwoStepLogin());
    }

    public function test_open_pages_stop_working_when_two_step_login_is_missing(): void
    {
        $this->assertContains('App\Http\Middleware\RequireTwoStepLogin', Livewire::getPersistentMiddleware());
        $this->assertTrue(Filament::getPanel('admin')->isMultiFactorAuthenticationRequired());
    }
}
