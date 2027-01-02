{{-- Next to the label of the barcode field while the product database answers, which can take a while. --}}
<div role="status">
    <p wire:loading.delay.long.flex wire:target="data.barcode" class="items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">
        <x-filament::loading-indicator class="size-4 shrink-0" />
        {{ __('Looking up …') }}
    </p>
</div>
