@props(['busy' => __('One moment …')])

{{-- The busy text replaces the label while the form is sent (resources/js/submit-once.js). --}}
<button data-busy="{{ $busy }}" {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full rounded-lg bg-primary px-4 py-3 text-base font-semibold text-on-primary hover:bg-primary-hover focus:ring-2 focus:ring-primary/50 focus:outline-none disabled:opacity-50 aria-disabled:opacity-50']) }}>
    {{ $slot }}
</button>
