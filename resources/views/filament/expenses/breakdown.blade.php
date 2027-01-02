@use(App\Modules\Expenses\Models\Expense)
<x-filament-widgets::widget>
    @foreach ($groups as $heading => $totals)
        <x-filament::section :heading="$heading" style="margin-block-start: {{ $loop->first ? '0' : '1rem' }}">
            <ul style="display: grid; gap: .875rem">
                @foreach ($totals as $label => $total)
                    <li wire:key="{{ $heading }}-{{ $label }}" style="font-size: .875rem">
                        <div style="display: flex; justify-content: space-between; gap: 1rem">
                            <span>{{ $label }}</span>
                            <strong style="white-space: nowrap; font-variant-numeric: tabular-nums">{{ Expense::money($total) }}</strong>
                        </div>
                        {{-- Decorative: the amount is printed above it. --}}
                        <div aria-hidden="true" style="margin-block-start: .375rem; height: .5rem; min-width: 2px; border-radius: 0 4px 4px 0; background: var(--primary-600); width: {{ round($total / $totals->max() * 100, 1) }}%"></div>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endforeach
</x-filament-widgets::widget>
