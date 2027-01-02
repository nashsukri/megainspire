<?php

namespace Tests\Feature\Expenses;

use App\Filament\Resources\Commitments\Pages\CreateCommitment;
use App\Filament\Resources\Commitments\Pages\EditCommitment;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Filament\Resources\Commitments\Widgets\UpcomingBills;
use App\Models\User;
use App\Modules\Expenses\Actions\PayCommitment;
use App\Modules\Expenses\Actions\SendBillReminders;
use App\Modules\Expenses\Enums\BillFrequency;
use App\Modules\Expenses\Enums\SplitType;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Bills that come every 3 months, 6 months or year. */
class BillFrequencyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->travelTo('2027-03-10 09:00');
        Filament::setCurrentPanel('admin');
        $this->owner = User::factory()->withRole('super_admin')->create();
        $this->actingAs($this->owner);
    }

    private function bill(BillFrequency $frequency, string $start, array $attributes = []): Commitment
    {
        return Commitment::factory()->create($attributes + [
            'user_id' => $this->owner->id, 'every_months' => $frequency, 'starts_on' => $start, 'due_day' => (int) substr($start, 8),
        ]);
    }

    private function pay(Commitment $bill, string $month): Expense
    {
        return app(PayCommitment::class)->handle($bill, CarbonImmutable::parse($month), [
            'amount' => '90', 'spent_on' => '2027-03-10', 'payment_method' => 'cash',
        ], $this->owner)->first();
    }

    /** @return array<string, array{BillFrequency, string, list<string>}> */
    public static function calendars(): array
    {
        return [
            'monthly' => [BillFrequency::Monthly, '2027-10-05', ['2027-10', '2027-11', '2027-12', '2028-01', '2028-02', '2028-03', '2028-04', '2028-05', '2028-06', '2028-07', '2028-08', '2028-09', '2028-10', '2028-11', '2028-12']],
            'quarterly' => [BillFrequency::Quarterly, '2027-02-28', ['2027-02', '2027-05', '2027-08', '2027-11', '2028-02', '2028-05', '2028-08', '2028-11']],
            'quarterly from December' => [BillFrequency::Quarterly, '2027-12-31', ['2027-12', '2028-03', '2028-06', '2028-09', '2028-12']],
            'half-yearly' => [BillFrequency::HalfYearly, '2027-09-15', ['2027-09', '2028-03', '2028-09']],
            'yearly' => [BillFrequency::Yearly, '2027-01-31', ['2027-01', '2028-01']],
        ];
    }

    /** @param list<string> $expected */
    #[DataProvider('calendars')]
    public function test_the_list_and_the_calculation_agree_on_the_months(BillFrequency $frequency, string $start, array $expected): void
    {
        $bill = $this->bill($frequency, $start)->fresh();
        $listed = $calculated = [];
        for ($month = CarbonImmutable::parse('2026-11-01'); $month->year < 2029; $month = $month->addMonth()) {
            if (Commitment::query()->activeIn($month)->exists()) {
                $listed[] = $month->format('Y-m');
            }
            if ($bill->isActiveIn($month)) {
                $calculated[] = $month->format('Y-m');
            }
        }

        $this->assertSame($expected, $calculated);
        $this->assertSame($expected, $listed);
    }

    public function test_yearly_bill_is_added_with_one_date_and_opens_its_own_month(): void
    {
        Livewire::test(CreateCommitment::class)
            ->assertFormFieldVisible('due_day')
            ->fillForm(['ledger' => 'personal', 'name' => 'Road tax', 'category' => 'transport', 'amount' => '90', 'every_months' => 12])
            ->assertFormFieldHidden('due_day')->assertSee('It then returns every year.')
            ->fillForm(['starts_on' => '2027-09-23', 'months' => 3])
            ->assertFormSet(['ends_on' => '2029-09-30'])
            ->call('create')->assertHasNoFormErrors()->assertRedirect('/admin/commitments?month=2027-09');

        $bill = Commitment::sole();
        $this->assertSame([BillFrequency::Yearly, 23, 3], [$bill->every_months, $bill->due_day, $bill->numberOfPayments()]);
        $this->assertSame(2, $bill->numberIn(CarbonImmutable::parse('2028-09-01')));

        Livewire::test(ListCommitments::class)->assertCanNotSeeTableRecords([$bill]);
        Livewire::withQueryParams(['month' => '2027-09'])->test(ListCommitments::class)->assertCanSeeTableRecords([$bill])
            ->assertSee('Due 23 Sep · Every year · Payment 1 of 3');

        Livewire::test(EditCommitment::class, ['record' => $bill->id])
            ->assertFormSet(['every_months' => BillFrequency::Yearly, 'months' => 3])
            ->fillForm(['every_months' => 6])->assertFormSet(['ends_on' => '2028-09-30'])
            ->fillForm(['every_months' => 1, 'due_day' => 5])->call('save')->assertHasNoFormErrors();
        $this->assertSame([BillFrequency::Monthly, 5], [$bill->fresh()->every_months, $bill->fresh()->due_day]);
    }

    public function test_only_its_own_months_can_be_paid_or_missed(): void
    {
        $bill = $this->bill(BillFrequency::HalfYearly, '2026-02-20');
        $months = fn () => array_map(fn (CarbonImmutable $month) => $month->format('Y-m'), $bill->fresh()->missedMonths());
        $this->assertSame(['2026-02', '2026-08', '2027-02'], $months());

        $this->pay($bill, '2026-08-01');
        $this->assertSame(['2026-02', '2027-02'], $months());

        $this->expectException(ValidationException::class);
        $this->pay($bill, '2027-03-01');
    }

    public function test_coming_up_lists_the_next_date_per_company(): void
    {
        [$alpha, $beta] = Company::factory()->count(2)->sequence(['name' => 'Alpha'], ['name' => 'Beta'])->create();
        $alpha->members()->attach($this->owner, ['role' => 'manager']);
        $beta->members()->attach($this->owner, ['role' => 'manager']);
        $this->bill(BillFrequency::Monthly, '2027-03-01', ['name' => 'Phone']);
        $tax = $this->bill(BillFrequency::Yearly, '2027-03-25', ['name' => 'Road tax']);
        $this->bill(BillFrequency::Yearly, '2026-06-09', ['name' => 'Insurance', 'company_id' => $alpha->id])
            ->forceFill(['split_company_id' => $beta->id, 'split_type' => SplitType::Turns])->save();

        Livewire::test(UpcomingBills::class, ['activeTab' => 'all'])->assertSeeInOrder(['Road tax', '25 Mar 2027', 'Insurance', '9 Jun 2027'])->assertDontSee('Phone');
        Livewire::test(UpcomingBills::class, ['activeTab' => "company-{$beta->id}"])->assertSee('9 Jun 2027')->assertDontSee('Road tax');
        Livewire::test(UpcomingBills::class, ['activeTab' => "company-{$alpha->id}"])->assertSee('9 Jun 2028');

        $this->pay($tax, '2027-03-01');
        Livewire::test(UpcomingBills::class, ['activeTab' => 'personal'])->assertSee('25 Mar 2028')->assertDontSee('Insurance');

        $other = User::factory()->withRole('super_admin')->create();
        $this->actingAs($other);
        Livewire::test(UpcomingBills::class, ['activeTab' => 'all'])->assertDontSee('Road tax')->assertDontSee('Coming up');
    }

    /** @return array<string, array{BillFrequency, string, list<string>}> */
    public static function reminders(): array
    {
        return [
            'yearly' => [BillFrequency::Yearly, '2027-05-12', ['12 Apr', '9 May', '12 May', '13 May', '17 May']],
            'half-yearly' => [BillFrequency::HalfYearly, '2027-05-12', ['12 Apr', '9 May', '12 May', '13 May', '17 May']],
            'quarterly' => [BillFrequency::Quarterly, '2027-05-12', ['9 May', '12 May', '13 May', '17 May']],
        ];
    }

    /** @param list<string> $expected */
    #[DataProvider('reminders')]
    public function test_rare_bills_get_an_extra_reminder_30_days_before(BillFrequency $frequency, string $start, array $expected): void
    {
        Notification::fake();
        $this->bill($frequency, $start);

        $days = [];
        for ($day = CarbonImmutable::parse('2027-04-01 08:00'); $day->lte('2027-05-20'); $day = $day->addDay()) {
            $this->travelTo($day);
            if (app(SendBillReminders::class)->handle() > 0) {
                $days[] = $day->format('j M');
            }
        }
        $this->assertSame($expected, $days);
    }

    public function test_early_reminder_reaches_over_a_short_month(): void
    {
        Notification::fake();
        $this->travelTo('2027-01-31 08:00');
        $this->bill(BillFrequency::Yearly, '2027-03-02');

        $this->assertSame(1, app(SendBillReminders::class)->handle());
    }
}
