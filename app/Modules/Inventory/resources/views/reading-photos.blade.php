{{-- In the "Fill in from photos" dialog while the AI model answers, which can take a while. --}}
<div role="status">
    <p wire:loading.flex wire:target="callMountedAction" class="items-center gap-2 text-sm font-medium">
        <x-filament::loading-indicator class="size-5 shrink-0" />
        {{ __('Photos are being read. This can take a moment …') }}
    </p>
</div>
