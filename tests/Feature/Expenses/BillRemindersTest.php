<?php

namespace Tests\Feature\Expenses;

use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Expenses\Actions\PayCommitment;
use App\Modules\Expenses\Actions\SendBillReminders;
use App\Modules\Expenses\Enums\SplitType;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Notifications\BillsToPay;
use App\Modules\Expenses\Support\UnpaidBill;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class BillRemindersTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->travelTo('2027-03-01 08:00');
        $this->owner = User::factory()->withRole('super_admin')->create();
    }

    private function bill(array $attributes = [], ?User $user = null): Commitment
    {
        return Commitment::factory()->create(['user_id' => ($user ?? $this->owner)->id, 'starts_on' => '2027-03-01', ...$attributes]);
    }

    /** @return list<string> days on which a reminder went out */
    private function remindedOn(string $from, string $to): array
    {
        $days = [];
        for ($day = CarbonImmutable::parse($from); $day->lte(CarbonImmutable::parse($to)); $day = $day->addDay()) {
            $this->travelTo($day->setTime(8, 0));
            if (app(SendBillReminders::class)->handle() > 0) {
                $days[] = $day->format('j M');
            }
        }

        return $days;
    }

    public function test_reminder_comes_before_on_and_after_the_due_day_then_on_mondays(): void
    {
        Notification::fake();
        $this->bill(['due_day' => 10, 'ends_on' => '2027-03-31']);

        // 15, 22 and 29 March 2027 are Mondays.
        $this->assertSame(['7 Mar', '10 Mar', '11 Mar', '15 Mar', '22 Mar', '29 Mar', '5 Apr'], $this->remindedOn('2027-03-01', '2027-04-06'));
    }

    public function test_reminder_ahead_crosses_into_the_next_month(): void
    {
        Notification::fake();
        $this->bill(['due_day' => 1, 'starts_on' => '2027-04-01']);

        $this->assertSame(['29 Mar', '1 Apr', '2 Apr'], $this->remindedOn('2027-03-25', '2027-04-03'));
    }

    public function test_paying_stops_the_reminders(): void
    {
        Notification::fake();
        $bill = $this->bill(['due_day' => 10]);
        $this->actingAs($this->owner);
        app(PayCommitment::class)->handle($bill, CarbonImmutable::parse('2027-03-01'), ['amount' => '95.00', 'spent_on' => '2027-03-01', 'payment_method' => 'cash'], $this->owner);

        $this->assertSame([], $this->remindedOn('2027-03-05', '2027-03-20'));
    }

    public function test_one_reminder_a_day_covers_every_bill(): void
    {
        Notification::fake();
        $this->bill(['due_day' => 1]);
        $this->bill(['due_day' => 4, 'name' => 'Water']);

        $this->artisan('inspireone:bill-reminders')->expectsOutput('1 reminder(s) queued.')->assertSuccessful();
        $this->artisan('inspireone:bill-reminders')->expectsOutput('0 reminder(s) queued.')->assertSuccessful();

        Notification::assertSentToTimes($this->owner, BillsToPay::class, 1);
        $this->assertSame(0, AuditLog::query()->where('event', 'updated')->count());
    }

    public function test_people_hear_only_about_bills_they_may_see(): void
    {
        $other = User::factory()->withRole('super_admin')->create();
        $staff = User::factory()->withRole('administrator')->create();
        $company = Company::factory()->create(['name' => 'Alpha']);
        $company->members()->attach($this->owner, ['role' => 'manager']);
        $this->bill(['due_day' => 1, 'name' => 'My own']);
        $this->bill(['due_day' => 1, 'name' => 'Rent', 'company_id' => $company->id]);
        $this->bill(['due_day' => 1, 'name' => 'Private'], $other);
        $this->bill(['due_day' => 1, 'name' => 'No access'], $staff);

        $this->assertSame(['My own' => 'Personal', 'Rent' => 'Alpha'], UnpaidBill::for($this->owner)->pluck('payers', 'name')->all());
        $this->assertSame(['Private'], UnpaidBill::for($other)->pluck('name')->all());
        $this->assertCount(0, UnpaidBill::for($staff));

        $this->owner->update(['is_active' => false]);
        $this->assertCount(0, UnpaidBill::for($this->owner));
    }

    public function test_shared_bill_and_earlier_months_are_listed(): void
    {
        $companies = Company::factory()->count(2)->sequence(['name' => 'Alpha'], ['name' => 'Beta'])->create();
        $companies->each(fn (Company $company) => $company->members()->attach($this->owner, ['role' => 'manager']));
        $this->bill(['due_day' => 1, 'starts_on' => '2027-02-01'])
            ->forceFill(['company_id' => $companies[0]->id, 'split_company_id' => $companies[1]->id, 'split_type' => SplitType::Half])->save();

        $bills = UnpaidBill::for($this->owner);
        $this->assertSame(['2027-02-01', '2027-03-01'], $bills->map(fn (UnpaidBill $bill) => $bill->due->toDateString())->all());
        $this->assertSame([true, false], $bills->map->isOverdue()->all());
        $this->assertSame('Alpha and Beta', $bills[0]->payers);
        $this->assertSame(100.0, $bills[0]->amount);

        $companies->each->update(['is_active' => false]);
        $this->assertCount(0, UnpaidBill::for($this->owner));
    }

    public function test_email_lists_the_bills_and_the_bell_and_queue_keep_them_private(): void
    {
        config(['queue.default' => 'database']);
        $this->bill(['due_day' => 1, 'name' => 'Clinic | <b>loan</b>', 'amount' => 1234.5]);
        app(SendBillReminders::class)->handle();

        $this->assertSame(2, DB::table('jobs')->count());
        $this->assertStringNotContainsString('Clinic', DB::table('jobs')->pluck('payload')->implode(' '));

        $mail = (new BillsToPay)->toMail($this->owner);
        $this->assertSame('Bills to pay: 1 due soon', $mail->subject);
        $html = (string) $mail->render();
        $this->assertStringContainsString('Clinic / &lt;b&gt;loan&lt;/b&gt;', $html);
        $this->assertStringContainsString('RM 1,234.50', $html);
        $this->assertStringContainsString('1 Mar 2027', $html);
        $this->assertStringContainsString('/admin/commitments?month=2027-03', $html);

        // The worker stops above its memory limit, which the whole suite in one process exceeds.
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--memory' => 1024])->assertSuccessful();
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $bell = $this->owner->notifications()->sole()->data;
        $this->assertSame('Bills to pay: 1 due soon', $bell['title']);
        $this->assertStringNotContainsString('Clinic', json_encode($bell));
    }

    public function test_nothing_is_sent_when_the_bill_was_paid_before_the_queue_ran(): void
    {
        $this->assertFalse((new BillsToPay)->shouldSend($this->owner, 'mail'));
        $this->bill(['due_day' => 1]);
        $this->assertTrue((new BillsToPay)->shouldSend($this->owner, 'mail'));
    }

    public function test_everybody_sets_their_own_reminders(): void
    {
        Notification::fake();
        $other = User::factory()->withRole('super_admin')->create();
        $this->bill(['due_day' => 8]);
        $this->actingAs($this->owner);

        Livewire::test(ListCommitments::class)->assertActionHasLabel('reminders', 'Reminders: on')
            ->mountAction('reminders')->assertSchemaStateSet(['days' => '3'])
            ->setActionData(['days' => '7'])->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame(['1 Mar'], $this->remindedOn('2027-03-01', '2027-03-04'));

        Livewire::test(ListCommitments::class)->callAction('reminders', ['days' => 'off'])->assertActionHasLabel('reminders', 'Reminders: off');
        $this->assertNull($this->owner->fresh()->bill_reminder_days);
        $this->assertSame([], $this->remindedOn('2027-03-05', '2027-03-16'));

        Livewire::test(ListCommitments::class)->callAction('reminders', ['days' => '90'])->assertHasActionErrors(['days']);
        $this->assertSame(3, $other->fresh()->bill_reminder_days);
    }

    public function test_reminders_are_scheduled_in_the_morning(): void
    {
        $event = collect(app(Schedule::class)->events())->sole(fn ($event) => str_contains((string) $event->command, 'inspireone:bill-reminders'));

        foreach (['07:00' => false, '08:00' => true, '20:00' => true, '21:00' => false] as $time => $runs) {
            $this->travelTo('2027-03-01 '.$time);
            $this->assertSame($runs, $event->isDue(app()), $time);
        }
    }
}
