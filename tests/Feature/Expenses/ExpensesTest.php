<?php

namespace Tests\Feature\Expenses;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Expenses\Pages\EditExpense;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Filament\Resources\Expenses\Pages\ViewExpense;
use App\Filament\Resources\Expenses\Widgets\ExpenseBreakdown;
use App\Filament\Resources\Expenses\Widgets\ExpenseTotals;
use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Expenses\Actions\RecordReimbursement;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\ExpenseCsv;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExpensesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
        Storage::fake('local');

        $this->owner = User::factory()->withRole(RoleName::SuperAdmin->value)->create();
        // Staff have no access by default; these tests cover somebody the owner has let in.
        $this->staff = User::factory()->withRole(RoleName::EventConsultant->value)->create();
        $this->staff->givePermissionTo('expenses.use');
        $this->company = Company::factory()
            ->withMember($this->owner, CompanyRole::Manager)
            ->withMember($this->staff)
            ->create(['name' => 'Alpha Sdn Bhd']);
    }

    private function expense(User $user, ?Company $company = null, array $attributes = []): Expense
    {
        return Expense::factory()->for($user)->create(['company_id' => $company?->id] + $attributes);
    }

    /** @return array<string, array{string}> */
    public static function staffRoles(): array
    {
        return collect(RoleName::staff())->mapWithKeys(fn (string $role) => [$role => [$role]])->all();
    }

    #[DataProvider('staffRoles')]
    public function test_only_super_admins_have_the_tracker_by_default(string $role): void
    {
        $allowed = $role === RoleName::SuperAdmin->value;
        $this->actingAs(User::factory()->withRole($role)->create());

        $home = $this->get('/admin')->assertOk();
        $allowed ? $home->assertSee('/admin/expenses') : $home->assertDontSee('/admin/expenses');
        foreach (['/admin/expenses', '/admin/expenses/create', '/admin/companies'] as $url) {
            $this->get($url)->assertStatus($allowed ? 200 : 403);
        }
    }

    public function test_company_expenses_in_the_audit_log_are_for_super_admins_only(): void
    {
        $this->actingAs($this->owner);
        $this->expense($this->owner, $this->company, ['merchant' => 'Secret supplier']);
        $entry = AuditLog::query()->where('auditable_type', 'expense')->sole();
        $failedLogin = AuditLog::record('login_failed');

        Livewire::test(ListAuditLogs::class)->assertCanSeeTableRecords([$entry, $failedLogin]);
        $this->get("/admin/audit-logs/{$entry->id}")->assertOk();

        $this->actingAs(User::factory()->withRole(RoleName::Administrator->value)->create());
        Livewire::test(ListAuditLogs::class)->assertCanNotSeeTableRecords([$entry])->assertCanSeeTableRecords([$failedLogin]);
        $this->get("/admin/audit-logs/{$entry->id}")->assertNotFound();
        $this->assertFalse(auth()->user()->can('view', $entry));
    }

    public function test_personal_expense_with_a_receipt_is_recorded_from_the_form(): void
    {
        $this->actingAs($this->staff);

        Livewire::test(CreateExpense::class)
            ->assertFormSet(['ledger' => 'personal'])
            ->fillForm([
                'amount' => '1,250.50', 'category' => 'groceries', 'merchant' => 'Pasar', 'payment_method' => 'cash',
                'receipt_path' => UploadedFile::fake()->image('receipt.jpg'),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/expenses');

        $expense = Expense::sole();
        $this->assertTrue($expense->user->is($this->staff));
        $this->assertTrue($expense->isPersonal());
        $this->assertSame('1250.50', $expense->amount);
        $this->assertSame('receipt.jpg', $expense->receipt_name);
        $this->assertTrue($expense->spent_on->isToday());
        Storage::disk('local')->assertExists($expense->receipt_path);

        $this->get(route('files.expense-receipt', $expense))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_company_expense_remembers_the_last_company_and_who_paid(): void
    {
        $this->actingAs($this->staff);

        Livewire::test(CreateExpense::class)
            ->fillForm(['ledger' => (string) $this->company->id])
            ->fillForm(['amount' => '80', 'category' => 'equipment', 'paid_personally' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $expense = Expense::sole();
        $this->assertSame($this->company->id, $expense->company_id);
        $this->assertTrue($expense->isAwaitingReimbursement());

        Livewire::test(CreateExpense::class)->assertFormSet(['ledger' => (string) $this->company->id]);
        Livewire::withQueryParams(['ledger' => 'personal'])->test(CreateExpense::class)->assertFormSet(['ledger' => 'personal']);
    }

    public function test_form_rejects_bad_amounts_foreign_companies_and_mismatched_categories(): void
    {
        $this->actingAs($this->staff);
        $foreign = Company::factory()->create();

        foreach (['0', '-5', 'abc', '1.234'] as $amount) {
            Livewire::test(CreateExpense::class)->fillForm(['amount' => $amount, 'category' => 'meals'])
                ->call('create')->assertHasFormErrors(['amount']);
        }
        Livewire::test(CreateExpense::class)
            ->fillForm(['amount' => '5', 'ledger' => (string) $foreign->id, 'category' => 'meals'])
            ->call('create')->assertHasFormErrors(['ledger']);
        Livewire::test(CreateExpense::class)
            ->fillForm(['amount' => '5', 'ledger' => 'personal', 'category' => 'contractors'])
            ->call('create')->assertHasFormErrors(['category']);

        $this->assertSame(0, Expense::count());

        $this->expectException(ValidationException::class);
        app(SaveExpense::class)->handle([
            'ledger' => $foreign->id, 'amount' => '5', 'category' => 'meals', 'spent_on' => today(), 'payment_method' => 'cash',
        ], $this->staff);
    }

    public function test_personal_expenses_are_private_even_from_super_admins(): void
    {
        $private = $this->expense($this->staff, null, ['merchant' => 'Klinik', 'receipt_path' => 'expenses/receipts/a.jpg']);
        Storage::disk('local')->put('expenses/receipts/a.jpg', 'x');
        $this->actingAs($this->owner);

        Livewire::test(ListExpenses::class)->assertCanNotSeeTableRecords([$private]);
        $this->get("/admin/expenses/{$private->id}")->assertNotFound();
        $this->get("/admin/expenses/{$private->id}/edit")->assertNotFound();
        $this->get(route('files.expense-receipt', $private))->assertForbidden();
        $this->assertFalse($this->owner->can('view', $private));
    }

    public function test_personal_expenses_never_reach_the_audit_log(): void
    {
        $this->actingAs($this->staff);
        $private = $this->expense($this->staff, null, ['merchant' => 'Klinik']);
        $private->update(['amount' => 5]);

        app(SaveExpense::class)->handle([
            'ledger' => $this->company->id, 'merchant' => 'Hardware', 'category' => 'equipment',
        ], $this->staff, $private);
        app(SaveExpense::class)->handle([
            'ledger' => 'personal', 'merchant' => 'Farmasi', 'category' => 'health',
        ], $this->staff, $private->fresh());
        $private->fresh()->delete();

        $logs = AuditLog::query()->where('auditable_type', 'expense')->orderBy('id')->get();
        $this->assertSame(['updated', 'updated'], $logs->pluck('event')->all());
        $this->assertSame([['company_id' => $this->company->id], ['company_id' => null]], $logs->pluck('new_values')->all());
    }

    public function test_managers_see_all_company_expenses_and_members_only_their_own(): void
    {
        $byStaff = $this->expense($this->staff, $this->company);
        $byOwner = $this->expense($this->owner, $this->company);
        $elsewhere = $this->expense($this->owner, Company::factory()->create());

        $this->actingAs($this->owner);
        Livewire::test(ListExpenses::class)->assertCanSeeTableRecords([$byStaff, $byOwner])
            ->set('activeTab', "company-{$this->company->id}")
            ->assertCanSeeTableRecords([$byStaff, $byOwner])->assertCanNotSeeTableRecords([$elsewhere])
            ->set('activeTab', 'personal')->assertCanNotSeeTableRecords([$byStaff, $byOwner]);

        $this->actingAs($this->staff);
        Livewire::test(ListExpenses::class)->assertCanSeeTableRecords([$byStaff])->assertCanNotSeeTableRecords([$byOwner]);
        $this->get("/admin/expenses/{$byOwner->id}")->assertNotFound();
    }

    public function test_list_starts_on_this_month_and_totals_follow_the_filters(): void
    {
        $this->actingAs($this->owner);
        $now = $this->expense($this->owner, null, ['amount' => 10, 'category' => ExpenseCategory::Health]);
        $old = $this->expense($this->owner, null, ['amount' => 25, 'spent_on' => today()->subMonthNoOverflow()->startOfMonth()]);
        $owed = $this->expense($this->staff, $this->company, ['amount' => 7.5, 'paid_personally' => true, 'spent_on' => today()->subYears(2)]);

        Livewire::test(ListExpenses::class)
            ->assertCanSeeTableRecords([$now])->assertCanNotSeeTableRecords([$old, $owed])
            ->filterTable('period', ['value' => 'last_month'])
            ->assertCanSeeTableRecords([$old])->assertCanNotSeeTableRecords([$now])
            ->filterTable('period', ['value' => 'all'])->filterTable('claim', 'owed')
            ->assertCanSeeTableRecords([$owed])->assertCanNotSeeTableRecords([$now, $old]);

        $state = ['activeTab' => 'all', 'tableFilters' => ['period' => ['value' => 'this_month']]];
        Livewire::test(ExpenseTotals::class, $state)->assertSee('RM 10.00')->assertSee('RM 7.50');
        Livewire::test(ExpenseBreakdown::class, $state)->assertSee('Health')->assertSee('Personal and companies')->assertDontSee('Alpha Sdn Bhd');
        Livewire::test(ExpenseTotals::class, ['activeTab' => 'personal'] + $state)->assertSee('RM 0.00');
    }

    public function test_manager_marks_own_money_expenses_as_paid_back(): void
    {
        $expense = $this->expense($this->staff, $this->company, ['paid_personally' => true]);

        $this->actingAs($this->staff);
        Livewire::test(ViewExpense::class, ['record' => $expense->id])->assertActionHidden('reimburse')->assertActionVisible('edit');

        $this->actingAs($this->owner);
        Livewire::test(ViewExpense::class, ['record' => $expense->id])
            ->callAction('reimburse', ['paid_on' => today()->toDateString()])->assertHasNoActionErrors()
            ->assertActionHidden('reimburse')->assertActionHidden('edit')->assertActionVisible('undoReimbursement');
        $this->assertTrue($expense->fresh()->reimbursed_on->isToday());
        $this->assertSame($this->owner->id, $expense->fresh()->reimbursed_by);

        // Paid back: nobody changes it until that is undone.
        $this->actingAs($this->staff);
        $this->get("/admin/expenses/{$expense->id}/edit")->assertForbidden();

        app(RecordReimbursement::class)->undo($expense->fresh(), $this->owner);
        $this->assertTrue($expense->fresh()->isAwaitingReimbursement());

        $this->expectException(AuthorizationException::class);
        app(RecordReimbursement::class)->handle($expense->fresh(), $this->staff, today());
    }

    public function test_several_expenses_are_marked_as_paid_back_at_once(): void
    {
        $expenses = collect([1, 2])->map(fn () => $this->expense($this->staff, $this->company, ['paid_personally' => true]));
        $this->actingAs($this->owner);

        Livewire::test(ListExpenses::class)
            ->assertTableBulkActionHidden('reimburseSelected')
            ->filterTable('claim', 'owed')
            ->callTableBulkAction('reimburseSelected', $expenses, ['paid_on' => today()->toDateString()])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame(0, Expense::query()->awaitingReimbursement()->count());
    }

    public function test_manager_corrects_details_but_cannot_move_someone_elses_expense(): void
    {
        $expense = $this->expense($this->staff, $this->company, ['category' => 'meals']);
        $this->actingAs($this->owner);

        Livewire::test(EditExpense::class, ['record' => $expense->id])
            ->assertFormFieldDisabled('ledger')
            ->fillForm(['amount' => '12.30'])->call('save')->assertHasNoFormErrors();
        app(SaveExpense::class)->handle(['ledger' => 'personal'], $this->owner, $expense->fresh());

        $expense->refresh();
        $this->assertSame('12.30', $expense->amount);
        $this->assertSame($this->company->id, $expense->company_id);
        $this->assertTrue($expense->user->is($this->staff));
    }

    public function test_receipt_paths_cannot_be_forged_and_replaced_files_are_removed(): void
    {
        Storage::disk('local')->put('expenses/receipts/theirs.jpg', 'secret');
        $this->expense($this->owner, null, ['receipt_path' => 'expenses/receipts/theirs.jpg']);
        $this->actingAs($this->staff);

        Livewire::test(CreateExpense::class)
            ->fillForm(['amount' => '5', 'category' => 'meals'])
            ->set('data.receipt_path', ['x' => 'expenses/receipts/theirs.jpg'])
            ->call('create');
        $this->assertSame(0, Expense::query()->whereBelongsTo($this->staff)->whereNotNull('receipt_path')->count());

        Storage::disk('local')->put('expenses/receipts/old.jpg', 'old');
        $mine = $this->expense($this->staff, null, ['receipt_path' => 'expenses/receipts/old.jpg', 'receipt_name' => 'old.jpg']);
        Livewire::test(EditExpense::class, ['record' => $mine->id])
            ->set('data.receipt_path', [])
            ->set('data.receipt_path', [UploadedFile::fake()->create('new.pdf', 20, 'application/pdf')])
            ->call('save')->assertHasNoFormErrors();

        $mine->refresh();
        $this->assertSame('new.pdf', $mine->receipt_name);
        Storage::disk('local')->assertExists($mine->receipt_path);
        Storage::disk('local')->assertMissing('expenses/receipts/old.jpg');
        Storage::disk('local')->assertExists('expenses/receipts/theirs.jpg');
    }

    public function test_deleted_expense_can_be_restored_by_its_owner(): void
    {
        $expense = $this->expense($this->staff);
        $this->actingAs($this->staff);

        Livewire::test(ViewExpense::class, ['record' => $expense->id])->callAction('delete');
        $this->assertSoftDeleted($expense);
        Livewire::test(ViewExpense::class, ['record' => $expense->id])->callAction('restore');
        $this->assertNotSoftDeleted($expense);
    }

    public function test_archived_company_and_former_member_rules(): void
    {
        $expense = $this->expense($this->staff, $this->company, ['category' => 'meals']);
        $this->company->update(['is_active' => false]);
        $this->actingAs($this->staff);

        Livewire::test(CreateExpense::class)->assertFormSet(['ledger' => 'personal'])
            ->fillForm(['ledger' => (string) $this->company->id, 'amount' => '5', 'category' => 'meals'])
            ->call('create')->assertHasFormErrors(['ledger']);
        Livewire::test(EditExpense::class, ['record' => $expense->id])->fillForm(['amount' => '9'])->call('save')->assertHasNoFormErrors();

        $this->company->members()->detach($this->staff);
        $this->get("/admin/expenses/{$expense->id}")->assertOk();
        $this->get("/admin/expenses/{$expense->id}/edit")->assertForbidden();
    }

    public function test_csv_holds_only_listed_expenses_and_neutralises_formulas(): void
    {
        $this->expense($this->staff, $this->company, ['merchant' => '=HYPERLINK("http://x")', 'amount' => 12.5]);
        $this->expense($this->staff, null, ['merchant' => 'Klinik']);

        $stream = fopen('php://memory', 'w+');
        ExpenseCsv::write($stream, Expense::query()->visibleTo($this->owner));
        rewind($stream);
        $csv = stream_get_contents($stream);

        $this->assertStringContainsString('12.50', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Klinik', $csv);

        $this->actingAs($this->owner);
        Livewire::test(ListExpenses::class)->callAction('export')->assertFileDownloaded('expenses-'.today()->toDateString().'.csv');
    }

    public function test_companies_are_set_up_with_managers_and_members(): void
    {
        $finance = User::factory()->withRole(RoleName::FinanceOfficer->value)->create();
        $finance->givePermissionTo('expenses.use', 'expenses.manage_companies');
        $customer = User::factory()->withRole(RoleName::Customer->value)->create();
        $this->actingAs($finance);

        Livewire::test(CreateCompany::class)
            ->assertFormSet(['manager_ids' => [$finance->id]])
            ->fillForm(['name' => 'Beta Enterprise', 'member_ids' => [$this->staff->id]])
            ->call('create')->assertHasNoFormErrors();
        $beta = Company::query()->where('name', 'Beta Enterprise')->sole();
        $this->assertTrue($beta->isManagedBy($finance));
        $this->assertSame(CompanyRole::Member, $beta->roleOf($this->staff));
        $this->assertDatabaseHas('audit_logs', ['event' => 'members_changed', 'auditable_type' => 'company', 'auditable_id' => $beta->id]);

        Livewire::test(EditCompany::class, ['record' => $beta->id])
            ->fillForm(['manager_ids' => []])->call('save')->assertHasFormErrors(['manager_ids'])
            ->fillForm(['manager_ids' => [$finance->id], 'member_ids' => [$customer->id]])->call('save')->assertHasFormErrors(['member_ids.0'])
            ->fillForm(['manager_ids' => [$finance->id], 'member_ids' => []])->call('save')->assertHasNoFormErrors();
        $this->assertNull($beta->fresh()->roleOf($this->staff));

        // Setting up a company gives no access to the expenses of companies you are not in.
        $this->assertFalse($finance->can('view', $this->expense($this->staff, $this->company)));
        $this->assertTrue($finance->can('delete', $beta));
        $this->assertFalse($finance->can('delete', $this->company));

        $this->actingAs($this->staff)->get('/admin/companies')->assertForbidden();
    }

    public function test_phone_home_screen_manifest_and_add_button_are_on_the_expense_list(): void
    {
        $this->actingAs($this->owner);
        $this->get('/admin/expenses')->assertOk()->assertSee('expenses.webmanifest')->assertSee('mi-expense-add');
        $this->get('/admin')->assertOk()->assertDontSee('expenses.webmanifest');

        $manifest = json_decode((string) file_get_contents(public_path('expenses.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->get($manifest['start_url'])->assertOk();
        $this->get($manifest['shortcuts'][0]['url'])->assertOk();
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
    }

    public function test_migration_gives_a_live_site_the_new_permissions_without_touching_custom_roles(): void
    {
        $migration = require database_path('migrations/2027_01_02_100000_create_expense_tables.php');
        Permission::query()->whereIn('name', ['expenses.use', 'expenses.manage_companies'])->delete();
        $role = Role::findByName(RoleName::EventConsultant->value);
        $role->revokePermissionTo('partners.view');

        // Only the permission step: rebuilding tables would end the test's transaction on MariaDB.
        (fn () => $this->grantPermissionsToExistingRoles())->call($migration);

        $role = Role::findByName(RoleName::EventConsultant->value);
        $this->assertFalse($role->hasPermissionTo('partners.view'));
        foreach (Role::all() as $role) {
            foreach (['expenses.use', 'expenses.manage_companies'] as $permission) {
                $this->assertSame($role->name === RoleName::SuperAdmin->value, $role->hasPermissionTo($permission), "$role->name $permission");
            }
        }
    }
}
