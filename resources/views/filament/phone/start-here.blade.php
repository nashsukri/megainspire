<x-filament-widgets::widget class="mi-start">
    <section class="mi-card" aria-labelledby="mi-waiting">
        <h2 id="mi-waiting">Waiting for you</h2>
        @if ($waiting)
            <ul class="mi-waiting">
                @foreach ($waiting as $item)
                    <li>
                        <a href="{{ $item['url'] }}">
                            <x-filament::icon :icon="$item['icon']" /><span>{{ $item['label'] }}</span>
                            <strong>{{ $item['count'] }}</strong><x-filament::icon icon="heroicon-m-chevron-right" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mi-done"><x-filament::icon icon="heroicon-o-check-circle" />Nothing is waiting. You're up to date.</p>
        @endif
    </section>
    @if ($actions)
        <section class="mi-card" aria-labelledby="mi-shortcuts">
            <h2 id="mi-shortcuts">Shortcuts</h2>
            @include('filament.phone.actions')
        </section>
    @endif
</x-filament-widgets::widget>
