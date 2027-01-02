@use(App\Modules\Expenses\Models\Expense)
<x-filament-widgets::widget>
    @if ($bills->isNotEmpty())
        <x-filament::section heading="Coming up" description="Bills that don't come every month. Tap one to open its month.">
            <ul class="mi-upcoming">
                @foreach ($bills as $bill)
                    <li wire:key="upcoming-{{ $bill['key'] }}">
                        <a href="{{ $bill['url'] }}">
                            <span>
                                <strong>{{ $bill['name'] }}</strong>
                                <small>{{ $bill['due']->format('j M Y') }} · {{ $bill['frequency'] }}</small>
                            </span>
                            <strong>{{ Expense::money($bill['amount']) }}</strong>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-widgets::widget>
