<?php

namespace Tests\Feature\Expenses;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\Commitments\Pages\CreateCommitment;
use App\Filament\Resources\Commitments\Pages\EditCommitment;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Filament\Resources\Commitments\Widgets\CommitmentBreakdown;
use App\Filament\Resources\Commitments\Widgets\CommitmentTotals;
use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Expenses\Actions\PayCommitment;
use App\Modules\Expenses\Actions\SaveCommitment;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Enums\CommitmentStatus;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Identity\Support\RoleName;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CommitmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private Company $company;

    private CarbonImmutable $march;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-03-10 09:00:00');
        // With a shifted clock, Livewire would take a fresh upload for an old one and delete it.
        config(['livewire.temporary_file_upload.cleanup' => false]);
        $this->march = CarbonImmutable::parse('2027-03-01');
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
        Storage::fake('local');

        $this->owner = User::factory()->withRole(RoleName::SuperAdmin->value)->create();
        $this->member = User::factory()->withRole(RoleName::EventConsultant->value)->create();
        $this->member->givePermissionTo('expenses.use');
        $this->company = Company::factory()->withMember($this->owner, CompanyRole::Manager)->withMember($this->member)
            ->create(['name' => 'Alpha Sdn Bhd']);
        $this->actingAs($this->owner);
    }

    private function commitment(?Company $company = null, array $attributes = [], ?User $user = null): Commitment
    {
        return Commitment::factory()->for($user ?? $this->owner)->create(['company_id' => $company?->id] + $attributes);
    }

    /** @param array<string, mixed> $data */
    private function pay(Commitment $commitment, CarbonImmutable $month, array $data = []): Expense
    {
        return app(PayCommitment::class)->handle($commitment->fresh(), $month, $data + [
            'amount' => '100', 'spent_on' => today(), 'payment_method' => 'bank_transfer',
        ], $this->owner)->first();
    }

    public function test_commitment_is_added_for_a_company(): void
    {
        Livewire::withQueryParams(['ledger' => (string) $this->company->id])->test(CreateCommitment::class)
            ->assertFormSet(['ledger' => (string) $this->company->id, 'starts_on' => '2027-03-01'])
            ->fillForm(['name' => 'Premises rental', 'category' => 'rent', 'amount' => '2,500', 'due_day' => 5, 'merchant' => 'Landlord'])
            ->call('create')->assertHasNoFormErrors()->assertRedirect('/admin/commitments');

        $commitment = Commitment::sole();
        $this->assertSame([$this->company->id, '2500.00', 5], [$commitment->company_id, $commitment->amount, $commitment->due_day]);

        Livewire::test(EditCommitment::class, ['record' => $commitment->id])
            ->assertFormSet(['ledger' => (string) $this->company->id])
            ->fillForm(['amount' => '2600', 'ends_on' => '2027-01-01'])->call('save')->assertHasFormErrors(['ends_on'])
            ->fillForm(['ends_on' => '2027-12-31'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('2600.00', $commitment->fresh()->amount);
    }

    public function test_paying_from_the_list_creates_an_expense_once(): void
    {
        $commitment = $this->commitment($this->company, ['name' => 'Electricity', 'merchant' => 'TNB', 'amount' => 300]);

        Livewire::test(ListCommitments::class)
            ->assertSee('Due in 5 days')->assertSee('March 2027')
            ->mountTableAction('pay', $commitment)->assertTableActionDataSet(['amount' => '300.00'])
            ->setTableActionData(['amount' => '287.45', 'paid_personally' => true])
            ->set('mountedActions.0.data.receipt_path', [UploadedFile::fake()->image('bill.jpg')])
            ->callMountedTableAction()->assertHasNoTableActionErrors()
            ->assertSee('Paid 10 Mar')->assertSee('RM 287.45')
            ->assertTableActionHidden('pay', $commitment)->assertTableActionVisible('payment', $commitment);

        $expense = Expense::sole();
        $this->assertSame(['287.45', 'TNB', 'Electricity, March 2027', 'bill.jpg'], [$expense->amount, $expense->merchant, $expense->notes, $expense->receipt_name]);
        $this->assertSame($this->company->id, $expense->company_id);
        $this->assertTrue($expense->isAwaitingReimbursement());
        $this->assertSame('2027-03-01', $expense->commitment_month->toDateString());
        $this->get("/admin/expenses/{$expense->id}")->assertOk()->assertSee('Electricity, March 2027');

        $this->expectException(ValidationException::class);
        $this->pay($commitment, $this->march);
    }

    public function test_deleting_or_moving_the_payment_makes_the_month_unpaid_again(): void
    {
        $commitment = $this->commitment($this->company);
        $this->pay($commitment, $this->march)->delete();
        $this->assertCount(0, $commitment->fresh()->paymentsIn($this->march));

        $expense = $this->pay($commitment, $this->march);
        app(SaveExpense::class)->handle(['ledger' => 'personal', 'category' => 'utilities'], $this->owner, $expense->fresh());
        $this->assertNull($expense->fresh()->commitment_id);
        $this->assertCount(0, $commitment->fresh()->paymentsIn($this->march));
    }

    public function test_status_and_due_day_follow_the_month(): void
    {
        $commitment = $this->commitment(null, ['due_day' => 31, 'starts_on' => '2027-02-01', 'ends_on' => '2027-04-30']);

        $this->assertSame('2027-02-28', $commitment->dueIn($this->march->subMonth())->toDateString());
        $this->assertSame(CommitmentStatus::Overdue, $commitment->statusIn($this->march->subMonth()));
        $this->assertSame(CommitmentStatus::Due, $commitment->statusIn($this->march));
        $commitment->update(['due_day' => 10]);
        $this->assertSame(CommitmentStatus::Due, $commitment->statusIn($this->march), 'Due today is not overdue.');
        $this->assertSame(['2027-02'], array_map(fn ($m) => $m->format('Y-m'), $commitment->missedMonths()));

        foreach (['2027-01' => false, '2027-02' => true, '2027-04' => true, '2027-05' => false, 'rubbish' => true] as $month => $listed) {
            $page = Livewire::withQueryParams(['month' => $month])->test(ListCommitments::class);
            $listed ? $page->assertCanSeeTableRecords([$commitment]) : $page->assertCanNotSeeTableRecords([$commitment]);
        }
    }

    public function test_totals_count_real_payments_and_follow_the_month_and_company(): void
    {
        $rent = $this->commitment($this->company, ['name' => 'Rent', 'category' => 'rent', 'amount' => 1000, 'due_day' => 1, 'starts_on' => '2027-02-01']);
        $power = $this->commitment($this->company, ['amount' => 300]);
        $this->commitment(null, ['name' => 'Home internet', 'category' => 'phone_internet', 'amount' => 89]);
        $this->pay($power, $this->march, ['amount' => '250']);
        $tab = "company-{$this->company->id}";

        Livewire::test(CommitmentTotals::class, ['activeTab' => 'all'])
            ->assertSee('RM 1,339.00')->assertSee('RM 250.00 paid')->assertSee('RM 1,089.00')->assertSee('1 overdue')
            ->assertSee('Unpaid from earlier months')->assertSee('Oldest: February 2027');
        Livewire::test(CommitmentTotals::class, ['activeTab' => $tab])->assertSee('RM 1,250.00')->assertSee('RM 1,000.00');
        Livewire::test(CommitmentTotals::class, ['activeTab' => $tab, 'month' => '2027-04'])->assertSee('RM 1,300.00')->assertSee('2 bills');
        Livewire::test(CommitmentBreakdown::class, ['activeTab' => 'all'])->assertSee('Per company')->assertSee('Alpha Sdn Bhd')->assertSee('Personal');

        $this->assertSame('1', CommitmentResource::getNavigationBadge());
        $this->pay($rent, $this->march->subMonth());
        $this->pay($rent, $this->march);
        $this->assertNull(CommitmentResource::getNavigationBadge());
        Livewire::test(CommitmentTotals::class, ['activeTab' => 'all'])->assertDontSee('Unpaid from earlier months');
    }

    public function test_only_the_owner_or_company_managers_see_and_pay_commitments(): void
    {
        $private = $this->commitment(null, [], $this->member);
        $shared = $this->commitment($this->company);

        Livewire::test(ListCommitments::class)->assertCanSeeTableRecords([$shared])->assertCanNotSeeTableRecords([$private]);
        $this->get("/admin/commitments/{$private->id}/edit")->assertNotFound();

        $this->actingAs($this->member);
        Livewire::test(ListCommitments::class)->assertCanSeeTableRecords([$private])->assertCanNotSeeTableRecords([$shared]);
        $this->get("/admin/commitments/{$shared->id}/edit")->assertNotFound();
        try {
            app(SaveCommitment::class)->handle(['ledger' => $this->company->id], $this->member);
            $this->fail('Members may not add company commitments.');
        } catch (ValidationException) {
        }

        $this->expectException(AuthorizationException::class);
        app(PayCommitment::class)->handle($shared, $this->march, [], $this->member);
    }

    public function test_personal_commitments_stay_out_of_the_audit_log(): void
    {
        $this->commitment(null, ['name' => 'Car loan'])->update(['amount' => 5]);
        $this->assertSame(0, AuditLog::query()->where('auditable_type', 'commitment')->count());

        $this->commitment($this->company);
        $this->assertSame(1, AuditLog::query()->where('auditable_type', 'commitment')->count());
        $admin = User::factory()->withRole(RoleName::Administrator->value)->create();
        $this->assertSame(0, AuditLog::query()->visibleTo($admin)->where('auditable_type', 'commitment')->count());
        $this->actingAs($admin)->get('/admin/commitments')->assertForbidden();
    }

    public function test_deleted_commitment_keeps_its_payments_and_archived_companies_stop(): void
    {
        $commitment = $this->commitment($this->company);
        $expense = $this->pay($commitment, $this->march);
        $this->assertFalse($this->owner->can('delete', $this->company));

        Livewire::test(EditCommitment::class, ['record' => $commitment->id])->callAction('delete');
        $this->assertModelMissing($commitment);
        $this->assertNull($expense->fresh()->commitment_id);
        $this->get("/admin/expenses/{$expense->id}")->assertOk();

        $other = $this->commitment($this->company);
        $this->company->update(['is_active' => false]);
        Livewire::test(ListCommitments::class)->assertCanNotSeeTableRecords([$other]);
    }

    private function secondCompany(): Company
    {
        return Company::factory()->withMember($this->owner, CompanyRole::Manager)->create(['name' => 'Beta Enterprise']);
    }

    public function test_instalments_stop_after_the_last_payment(): void
    {
        Livewire::test(CreateCommitment::class)
            ->fillForm(['ledger' => (string) $this->company->id])
            ->fillForm(['name' => 'SPayLater laptop', 'category' => 'equipment', 'amount' => '250', 'paid_personally' => true])
            ->set('data.months', '6')->assertFormSet(['ends_on' => '2027-08-31'])
            ->set('data.starts_on', '2027-02-15')->assertFormSet(['ends_on' => '2027-07-31'])
            ->set('data.ends_on', '2027-04-30')->assertFormSet(['months' => 3])
            ->call('create')->assertHasNoFormErrors();
        $plan = Commitment::sole();
        $this->assertSame([3, 2], [$plan->numberOfPayments(), $plan->numberIn($this->march)]);

        Livewire::test(EditCommitment::class, ['record' => $plan->id])->assertFormSet(['months' => 3]);
        Livewire::test(ListCommitments::class)->assertSee('Payment 2 of 3')
            ->mountTableAction('pay', $plan)->assertTableActionDataSet(['paid_personally' => true])
            ->callMountedTableAction()->assertHasNoTableActionErrors();
        $this->assertSame('SPayLater laptop, March 2027, payment 2 of 3', Expense::sole()->notes);
        $this->assertTrue(Expense::sole()->isAwaitingReimbursement());
        Livewire::withQueryParams(['month' => '2027-05'])->test(ListCommitments::class)->assertCanNotSeeTableRecords([$plan]);
    }

    public function test_bill_split_in_half_is_saved_for_both_companies(): void
    {
        $beta = $this->secondCompany();
        Livewire::test(CreateCommitment::class)
            ->fillForm(['ledger' => (string) $this->company->id])
            ->fillForm(['split_company_id' => $beta->id])
            ->fillForm(['name' => 'Telephone', 'category' => 'phone_internet', 'amount' => '100', 'split_type' => 'half'])
            ->call('create')->assertHasNoFormErrors();
        $bill = Commitment::sole();
        $alphaTab = ['activeTab' => "company-{$this->company->id}"];
        $betaTab = ['activeTab' => "company-{$beta->id}"];

        Livewire::test(ListCommitments::class)->assertSee('Alpha Sdn Bhd + Beta Enterprise (half each)')->assertSee('RM 100.00');
        Livewire::test(CommitmentTotals::class, $betaTab)->assertSee('RM 50.00');

        Storage::disk('local')->put('expenses/receipts/bill.jpg', 'x');
        app(PayCommitment::class)->handle($bill, $this->march, [
            'amount' => '90.01', 'spent_on' => today(), 'payment_method' => 'cash', 'receipt_path' => 'expenses/receipts/bill.jpg', 'receipt_name' => 'bill.jpg',
        ], $this->owner);

        [$first, $second] = Expense::query()->orderBy('id')->get()->all();
        $this->assertSame([[$this->company->id, '45.01'], [$beta->id, '45.00']], [[$first->company_id, $first->amount], [$second->company_id, $second->amount]]);
        $this->assertSame('Telephone, March 2027, half of RM 90.01', $second->notes);
        $this->assertNotSame($first->receipt_path, $second->receipt_path);
        Storage::disk('local')->assertExists([$first->receipt_path, $second->receipt_path]);

        Livewire::test(ListCommitments::class)->assertSee('RM 90.01')->assertSee('View Alpha Sdn Bhd')->assertSee('View Beta Enterprise');
        Livewire::test(CommitmentTotals::class, $alphaTab)->assertSee('RM 45.01 paid')->assertSee('RM 0.00');

        // One half removed: only that half is open again.
        $second->delete();
        $this->assertSame([$beta->id => 50.0], $bill->fresh()->unpaidIn($this->march));
        $this->pay($bill, $this->march, ['amount' => '45']);
        $this->assertSame([], $bill->fresh()->unpaidIn($this->march));
        $this->assertSame(2, Expense::count());
    }

    public function test_two_companies_take_turns(): void
    {
        $beta = $this->secondCompany();
        $bill = app(SaveCommitment::class)->handle([
            'ledger' => $this->company->id, 'split_company_id' => $beta->id, 'split_type' => 'turns', 'name' => 'Rent', 'category' => 'rent',
            'amount' => 1000, 'due_day' => 20, 'payment_method' => 'cash', 'starts_on' => '2027-03-01',
        ], $this->owner);

        foreach (['2027-03' => $this->company, '2027-04' => $beta, '2027-05' => $this->company, '2028-04' => $beta] as $month => $payer) {
            $this->assertSame([$payer->id => 1000.0], $bill->unpaidIn(CarbonImmutable::parse("$month-01")), $month);
            foreach ([$this->company, $beta] as $company) {
                $list = Livewire::withQueryParams(['month' => $month, 'tab' => "company-{$company->id}"])->test(ListCommitments::class);
                $company->is($payer) ? $list->assertCanSeeTableRecords([$bill]) : $list->assertCanNotSeeTableRecords([$bill]);
            }
        }
        $this->assertSame($beta->id, $this->pay($bill, $this->march->addMonth())->company_id);

        // An archived company drops out and the other one pays.
        $beta->update(['is_active' => false]);
        $this->assertSame([$this->company->id], $bill->fresh()->payersIn(CarbonImmutable::parse('2027-06-01')));
    }

    public function test_sharing_later_keeps_paid_months_paid_and_needs_both_companies(): void
    {
        $bill = $this->commitment($this->company);
        $this->pay($bill, $this->march);
        $beta = $this->secondCompany();
        $data = ['ledger' => $this->company->id, 'split_company_id' => $beta->id, 'split_type' => 'half'];
        app(SaveCommitment::class)->handle($data, $this->owner, $bill->fresh());
        $this->assertSame([], $bill->fresh()->unpaidIn($this->march));
        $this->assertSame([$this->company->id => 50.0, $beta->id => 50.0], $bill->fresh()->unpaidIn($this->march->addMonth()));
        $this->assertFalse($this->owner->can('delete', $beta));

        $alphaOnly = User::factory()->withRole(RoleName::SuperAdmin->value)->create();
        $this->company->members()->attach($alphaOnly, ['role' => 'manager']);
        $this->assertFalse($alphaOnly->can('view', $bill->fresh()));
        $this->assertSame(0, Commitment::query()->visibleTo($alphaOnly)->count());

        $this->expectException(ValidationException::class);
        app(SaveCommitment::class)->handle(['split_company_id' => $this->company->id] + $data, $this->owner, $bill->fresh());
    }
}
