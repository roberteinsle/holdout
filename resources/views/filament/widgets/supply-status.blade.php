<x-filament-widgets::widget>
    <x-filament::section :heading="__('Supply')">
        <x-slot name="afterHeader">
            <div class="flex items-center gap-4">
                @if ($people > 0 && ! $empty && $status->contains(fn ($item) => $item->missing() > 0))
                    <x-filament::link :href="$shoppingUrl" size="sm" icon="heroicon-m-shopping-cart">{{ __('Shopping list') }}</x-filament::link>
                @endif
                <x-filament::link :href="$detailsUrl" size="sm">{{ __('Details') }}</x-filament::link>
            </div>
        </x-slot>

        @if ($people === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Enter how many adults and children live in the household to see the amounts.') }}</p>
        @elseif ($empty)
            <p class="text-5xl font-bold tracking-tight tabular-nums">{{ trans_choice(':count day|:count days', 0) }}</p>
            <p class="mt-1 text-base">{{ trans_choice('of :count day|of :count days', $target) }}</p>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ __('Nothing recorded yet. Here you will see how far your supply gets you, per category.') }}</p>
        @else
            <div class="hd-level-{{ $overall->value }}">
                <p class="text-5xl font-bold tracking-tight tabular-nums">{{ trans_choice(':count day|:count days', $daysOfSupply) }}</p>
                <p class="mt-1 text-base">{{ trans_choice('of :count day|of :count days', $target) }}</p>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    <span class="hd-level-text inline-flex items-center gap-1.5 font-semibold">
                        <x-filament::icon :icon="$overall->getIcon()" class="h-5 w-5 shrink-0" />
                        {{ $overall->getLabel() }}
                    </span>
                    @if ($limitedBy && $daysOfSupply < $target)
                        <span class="text-gray-500 dark:text-gray-400">{{ __('Runs out first: :category', ['category' => __($limitedBy->target->category->name)]) }}</span>
                    @endif
                </div>
            </div>

            <ul class="mt-4 space-y-2.5">
                @foreach ($status as $item)
                    @php($level = $item->level())
                    <li class="hd-level-{{ $level->value }}">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="inline-flex min-w-0 items-center gap-1.5">
                                <x-filament::icon :icon="$level->getIcon()" class="hd-level-text h-4 w-4 shrink-0" :label="$level->getLabel()" />
                                <span class="truncate">{{ __($item->target->category->name) }}</span>
                            </span>
                            <span class="shrink-0 tabular-nums text-gray-500 dark:text-gray-400">{{ $item->percent() }} % · {{ trans_choice(':count day|:count days', $item->days()) }}</span>
                        </div>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                            <div class="hd-level-bar h-full rounded-full" style="width: {{ $item->percent() }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
