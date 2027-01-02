{{-- Phones: the menu opens with only the current group unfolded, so it fits the screen. Runs before Filament reads the setting. --}}
<style>
    @media (max-width: 63.99rem) {
        @foreach (\App\Filament\Support\PhoneMenu::groupIcons() as $group => $image)
            .fi-sidebar-group[data-group-label="{{ $group }}"] { --mi-group-icon: {!! $image !!}; }
        @endforeach
    }
</style>
<script>
    if (window.matchMedia('(max-width: 63.99rem)').matches && ! window.Alpine?.store('sidebar')) {
        const folded = [...document.querySelectorAll('.fi-sidebar-group[data-group-label]:not(.fi-active)')]
            .filter((group) => group.querySelector('.fi-sidebar-group-btn'))
        folded.forEach((group) => {
            group.classList.add('fi-collapsed')
            group.querySelector('.fi-sidebar-group-items').style.display = 'none'
        })
        document.querySelectorAll('.fi-sidebar-group.fi-active').forEach((group) => {
            group.classList.remove('fi-collapsed')
            group.querySelector('.fi-sidebar-group-items').style.display = ''
        })
        localStorage.setItem('filament:sidebar:collapsed_groups', JSON.stringify(folded.map((group) => group.dataset.groupLabel)))
    }
</script>
