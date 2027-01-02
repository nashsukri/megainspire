@use(App\Filament\Support\PhoneMenu)
@use(Filament\Facades\Filament)
@php
    $tabs = PhoneMenu::tabs();
    $actions = PhoneMenu::quickActions();
    $onHome = request()->routeIs('filament.admin.pages.dashboard');
@endphp
{{-- Phones and small tablets: the main places stay under the thumb. Wider screens use the side menu. --}}
<nav class="mi-bar" aria-label="Main places" x-data x-bind:inert="$store.sidebar.isOpenMobile">
    <a href="{{ Filament::getUrl() }}" class="mi-bar-item" @if ($onHome) aria-current="page" @endif>
        <x-filament::icon icon="heroicon-o-home" /><span>Home</span>
    </a>
    @foreach ($tabs as $tab)
        @if ($loop->index === 1 && $actions)
            @include('filament.phone.add')
        @endif
        <a href="{{ $tab['url'] }}" class="mi-bar-item" @if ($tab['active']) aria-current="page" @endif>
            <x-filament::icon :icon="$tab['icon']" /><span>{{ $tab['label'] }}</span>
            @if ($tab['badge'])
                <span class="mi-bar-badge">{{ $tab['badge'] }}</span>
            @endif
        </a>
    @endforeach
    @if ($actions && count($tabs) < 2)
        @include('filament.phone.add')
    @endif
    <button type="button" class="mi-bar-item" aria-controls="fi-main-sidebar" x-bind:aria-expanded="$store.sidebar.isOpen" x-on:click="$store.sidebar.open($event.currentTarget)">
        <x-filament::icon icon="heroicon-o-bars-3" /><span>Menu</span>
    </button>
</nav>
@if ($actions)
    <dialog id="mi-add-sheet" class="mi-sheet" aria-labelledby="mi-add-title" onclick="event.target === this && this.close()">
        <div class="mi-sheet-body">
            <div class="mi-sheet-head">
                <h2 id="mi-add-title">What would you like to do?</h2>
                <button type="button" class="mi-sheet-close" aria-label="Close" onclick="this.closest('dialog').close()"><x-filament::icon icon="heroicon-o-x-mark" /></button>
            </div>
            @include('filament.phone.actions')
        </div>
    </dialog>
@endif
