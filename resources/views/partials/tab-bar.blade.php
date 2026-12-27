{{-- Phones and small tablets only (see .hd-tab-bar in the theme); from "lg" on the sidebar is always visible. --}}
<nav class="hd-tab-bar" aria-label="{{ __('Quick navigation') }}" x-data="{}" x-bind:inert="$store.sidebar.isOpenMobile">
    @foreach ($tabs as $tab)
        <a href="{{ $tab['url'] }}" @class(['hd-tab', 'hd-tab-active' => $tab['active']]) @if ($tab['active']) aria-current="page" @endif>
            <span class="hd-tab-icon"><x-filament::icon :icon="$tab['icon']" class="size-7" /></span>
            {{ $tab['label'] }}
        </a>
    @endforeach
    <button type="button" class="hd-tab" aria-controls="fi-main-sidebar" x-bind:aria-expanded="$store.sidebar.isOpen" x-on:click="$store.sidebar.open($event.currentTarget)">
        <span class="hd-tab-icon"><x-filament::icon icon="heroicon-o-bars-3" class="size-7" /></span>
        {{ __('More') }}
    </button>
</nav>
