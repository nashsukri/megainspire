<ul class="mi-actions">
    @foreach ($actions as $action)
        <li>
            <a href="{{ $action['url'] }}"><span class="mi-actions-icon"><x-filament::icon :icon="$action['icon']" /></span>{{ $action['label'] }}</a>
        </li>
    @endforeach
</ul>
