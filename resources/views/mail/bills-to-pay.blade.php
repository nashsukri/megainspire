<x-mail::message>
# Hello {{ $name }}

These bills are not marked as paid in InspireONE.

@foreach ($groups as $title => $bills)
## {{ $title }}

<x-mail::table>
| Bill | Due | Amount |
|:-----|:----|-------:|
@foreach ($bills as $bill)
| **{{ str_replace('|', '/', $bill->name) }}** <br>{{ str_replace('|', '/', $bill->payers) }} | {{ $bill->due->format('j M Y') }} | {{ \App\Modules\Expenses\Models\Expense::money($bill->amount) }} |
@endforeach
</x-mail::table>
@endforeach

**Total: {{ \App\Modules\Expenses\Models\Expense::money($total) }}** (usual amounts)

<x-mail::button :url="$url">
Open my bills
</x-mail::button>

Already paid one? Choose **Pay** next to it and enter the amount, and its reminders stop. To change or switch off these emails, choose **Reminders** above your bills.
</x-mail::message>
