{{-- Shown when the next page takes longer than a moment, see resources/js/page-loading.js. --}}
<div role="status" class="hd-page-loading-ctn">
    <p id="hd-page-loading" class="hd-page-loading" hidden>
        <x-filament::loading-indicator class="size-5 shrink-0" />
        {{ __('Loading …') }}
    </p>
</div>
@vite('resources/js/page-loading.js')
