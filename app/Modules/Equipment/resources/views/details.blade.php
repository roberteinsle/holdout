{{-- Under the item's name in the list. On phones the status is here, so rows fit without scrolling sideways. --}}
<span class="mt-1 flex sm:hidden">
    <x-filament::badge :color="$status->getColor()" :icon="$status->getIcon()">{{ $status->getLabel() }}</x-filament::badge>
</span>
@if ($details !== '')
    <span class="block">{{ $details }}</span>
@endif
