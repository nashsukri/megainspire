<?php

namespace Tests\Feature\Expenses;

use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Expenses\Pages\EditExpense;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Filament\Resources\PaymentSources\Pages\CreatePaymentSource;
use App\Filament\Resources\PaymentSources\Pages\EditPaymentSource;
use App\Filament\Resources\PaymentSources\Pages\ListPaymentSources;
use App\Models\User;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Actions\SavePaymentSource;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\PaymentSource;
use App\Modules\Expenses\Support\CategoryChoices;
use App\Modules\Expenses\Support\ExpenseCsv;
use App\Modules\Expenses\Support\PaymentChoices;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Enums\IconSize;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentSourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
        $this->owner = User::factory()->withRole('super_admin')->create();
        $this->actingAs($this->owner);
    }

    public function test_people_keep_their_own_list(): void
    {
        $theirs = PaymentSource::factory()->create(['name' => 'Maybank']);

        Livewire::test(CreatePaymentSource::class)
            ->fillForm(['method' => 'debit_card', 'name' => ' CIMB '])->call('create')->assertHasNoFormErrors();
        $mine = PaymentSource::query()->where('user_id', $this->owner->id)->sole();
        $this->assertSame('Debit Card - CIMB', $mine->label());

        Livewire::test(ListPaymentSources::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs])
            ->assertSee('Debit Card - CIMB');
        $this->get("/admin/cards-and-wallets/{$theirs->id}/edit")->assertNotFound();
        $this->assertFalse($this->owner->can('update', $theirs));

        Livewire::test(EditPaymentSource::class, ['record' => $mine->id])
            ->fillForm(['method' => 'e_wallet', 'name' => 'TnG'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('E-Wallet - TnG', $mine->refresh()->label());
    }

    public function test_repeated_names_and_card_numbers_are_refused(): void
    {
        PaymentSource::factory()->for($this->owner)->create();

        Livewire::test(CreatePaymentSource::class)
            ->fillForm(['method' => 'debit_card', 'name' => 'cimb'])->call('create')->assertHasFormErrors(['name'])
            ->fillForm(['name' => '5123 4567 8901 2346'])->call('create')->assertHasFormErrors(['name'])
            ->fillForm(['name' => 'CIMB 2346'])->call('create')->assertHasNoFormErrors();
    }

    public function test_named_ways_to_pay_take_the_place_of_the_general_kind(): void
    {
        $card = PaymentSource::factory()->for($this->owner)->create();
        PaymentSource::factory()->for($this->owner)->create(['method' => PaymentMethod::EWallet, 'name' => 'Boost', 'is_active' => false]);
        PaymentSource::factory()->create(['name' => 'Maybank']);

        $this->assertSame(
            ['cash', "source-$card->id", 'credit_card', 'bank_transfer', 'e_wallet', 'other'],
            array_keys(PaymentChoices::options($this->owner)),
        );
        // An older expense keeps the general kind it was saved with.
        $this->assertArrayHasKey('debit_card', PaymentChoices::options($this->owner, 'debit_card'));
        $this->assertSame("source-$card->id", PaymentChoices::usual(PaymentMethod::DebitCard, $this->owner));
    }

    public function test_an_expense_remembers_its_card_and_can_be_found_by_it(): void
    {
        $card = PaymentSource::factory()->for($this->owner)->create();
        $other = Expense::factory()->for($this->owner)->create();

        Livewire::test(CreateExpense::class)
            ->fillForm(['ledger' => 'personal', 'amount' => '12', 'category' => 'meals', 'payment_method' => "source-$card->id"])
            ->call('create')->assertHasNoFormErrors();
        $expense = Expense::query()->where('payment_source_id', $card->id)->sole();
        $this->assertSame(PaymentMethod::DebitCard, $expense->payment_method);

        $this->get("/admin/expenses/{$expense->id}")->assertOk()->assertSee('Debit Card - CIMB');
        Livewire::test(ListExpenses::class)->filterTable('paid_with', "source-$card->id")
            ->assertCanSeeTableRecords([$expense])->assertCanNotSeeTableRecords([$other])
            ->filterTable('paid_with', 'cash')->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$expense]);

        $stream = fopen('php://memory', 'r+');
        ExpenseCsv::write($stream, Expense::query());
        rewind($stream);
        $this->assertStringContainsString('"Debit Card - CIMB"', stream_get_contents($stream));

        Livewire::test(EditExpense::class, ['record' => $expense->id])
            ->assertSchemaStateSet(['payment_method' => "source-$card->id"])
            ->fillForm(['payment_method' => 'cash'])->call('save')->assertHasNoFormErrors();
        $this->assertNull($expense->refresh()->payment_source_id);
        $this->assertSame(PaymentMethod::Cash, $expense->payment_method);
    }

    public function test_a_card_can_be_added_while_entering_an_expense(): void
    {
        $page = Livewire::test(CreateExpense::class)
            ->callAction(TestAction::make('addWayToPay')->schemaComponent('payment_method'), ['method' => 'e_wallet', 'name' => 'TnG'])
            ->assertHasNoFormErrors();
        $wallet = PaymentSource::query()->sole();
        $page->assertSchemaStateSet(['payment_method' => "source-$wallet->id"])
            ->mountAction(TestAction::make('addWayToPay')->schemaComponent('payment_method'))
            ->fillForm(['method' => 'e_wallet', 'name' => 'TnG'])->callMountedAction()->assertHasFormErrors(['name']);
        $this->assertSame(1, PaymentSource::query()->count());
    }

    public function test_somebody_elses_card_is_refused_but_kept_on_their_expense(): void
    {
        $company = Company::factory()->create();
        $colleague = User::factory()->withRole('super_admin')->create();
        $company->members()->attach([$this->owner->id => ['role' => 'manager'], $colleague->id => ['role' => 'member']]);
        $card = PaymentSource::factory()->for($colleague)->create(['name' => 'RHB']);
        $theirs = Expense::factory()->for($colleague)->for($company)->create(['payment_method' => 'debit_card', 'payment_source_id' => $card->id]);

        // A manager corrects the amount; the card stays as it was.
        Livewire::test(EditExpense::class, ['record' => $theirs->id])
            ->fillForm(['amount' => '9'])->call('save')->assertHasNoFormErrors();
        $this->assertSame($card->id, $theirs->refresh()->payment_source_id);

        $this->expectException(ValidationException::class);
        app(SaveExpense::class)->handle([
            'ledger' => 'personal', 'amount' => '5', 'category' => 'meals', 'spent_on' => today(), 'payment_method' => "source-$card->id",
        ], $this->owner);
    }

    public function test_paying_a_bill_starts_with_its_usual_card(): void
    {
        $card = PaymentSource::factory()->for($this->owner)->create();
        $bill = Commitment::factory()->for($this->owner)->create([
            'payment_method' => 'debit_card', 'payment_source_id' => $card->id, 'starts_on' => today()->startOfMonth(),
        ]);

        Livewire::test(ListCommitments::class)->mountTableAction('pay', $bill)
            ->assertSchemaStateSet(['payment_method' => "source-$card->id"])
            ->callMountedTableAction()->assertHasNoFormErrors();
        $this->assertSame($card->id, $bill->payments()->sole()->payment_source_id);
    }

    public function test_a_used_card_can_be_switched_off_but_not_deleted(): void
    {
        $card = PaymentSource::factory()->for($this->owner)->create();
        $this->assertTrue($this->owner->can('delete', $card));
        $expense = Expense::factory()->for($this->owner)->create(['payment_method' => 'debit_card', 'payment_source_id' => $card->id]);
        $this->assertFalse($this->owner->can('delete', $card));

        // Correcting the kind corrects the expenses paid with it.
        app(SavePaymentSource::class)->handle(['method' => 'credit_card', 'is_active' => false], $this->owner, $card);
        $this->assertSame(PaymentMethod::CreditCard, $expense->refresh()->payment_method);
        $this->assertSame('Credit Card - CIMB', $expense->paidWithLabel());
        $this->assertArrayNotHasKey("source-$card->id", PaymentChoices::options($this->owner));
    }

    public function test_every_category_and_kind_has_an_icon_and_the_most_used_come_first(): void
    {
        foreach ([...ExpenseCategory::cases(), ...PaymentMethod::cases()] as $case) {
            $this->assertNotEmpty(svg($case->getIcon()->getIconForSize(IconSize::Large))->contents());
        }

        $this->assertSame(ExpenseCategory::Groceries, CategoryChoices::byUse($this->owner, company: false)->first());
        Expense::factory()->for($this->owner)->count(2)->create(['category' => 'health', 'spent_on' => today()]);
        $this->assertSame(ExpenseCategory::Health, CategoryChoices::byUse($this->owner, company: false)->first());
        $this->assertSame(ExpenseCategory::Transport, CategoryChoices::byUse($this->owner, company: true)->first());
    }
}
