{{-- Phones: "add" stays under the thumb. Wider screens use the button in the page header. --}}
<style>
    .mi-expense-add { position: fixed; inset-inline-end: 1rem; bottom: calc(1rem + env(safe-area-inset-bottom)); z-index: 5; display: grid; place-items: center; width: 3.5rem; height: 3.5rem; border-radius: 999px; background: #e0006f; color: #fff; box-shadow: 0 6px 18px rgb(0 0 0 / .3) }
    .mi-expense-add:focus-visible { outline: 3px solid var(--primary-300); outline-offset: 3px }
    @media (max-width: 639.98px) {
        .mi-expense-add-desktop { display: none !important }
        .fi-page { padding-block-end: 4.5rem }
        {{-- Six-figure totals fit side by side. --}}
        .fi-wi-stats-overview-stat { padding: 1rem }
        .fi-wi-stats-overview-stat-value { font-size: 1.0625rem; line-height: 1.5rem }
    }
    @media (min-width: 640px) { .mi-expense-add { display: none } }
</style>
<a href="{{ $this->addUrl() }}" class="mi-expense-add" aria-label="Add {{ static::getResource()::getModelLabel() }}">
    <x-filament::icon icon="heroicon-o-plus" style="width: 1.75rem; height: 1.75rem" />
</a>
