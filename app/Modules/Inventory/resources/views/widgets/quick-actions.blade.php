<x-filament-widgets::widget>
    @if ($empty)
        <x-filament::section :heading="__('Your household is ready')" icon="heroicon-o-check-circle" icon-color="success">
            <p>{{ __('Start with what is already in your kitchen. Step by step you see how many days your supply lasts.') }}</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <x-filament::button :href="$scanUrl" tag="a" size="xl" icon="heroicon-o-qr-code" class="w-full">
                    {{ __('Scan the first product') }}
                </x-filament::button>
                <x-filament::button :href="$addProductUrl" tag="a" size="xl" color="gray" icon="heroicon-o-pencil-square" class="w-full">
                    {{ __('Enter it by hand') }}
                </x-filament::button>
            </div>
        </x-filament::section>
    @else
        <div class="grid grid-cols-2 gap-3">
            <x-filament::button :href="$scanUrl" tag="a" size="xl" icon="heroicon-o-qr-code" class="w-full">
                {{ __('Scan') }}
            </x-filament::button>
            <x-filament::button :href="$addBatchUrl" tag="a" size="xl" color="gray" icon="heroicon-o-plus" class="w-full">
                {{ __('Add batch') }}
            </x-filament::button>
        </div>
    @endif
</x-filament-widgets::widget>
