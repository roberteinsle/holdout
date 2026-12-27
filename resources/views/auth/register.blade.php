<x-guest-layout :title="__('Set up your household')">
    <h1 class="mb-1 text-lg font-semibold">{{ __('Set up your household') }}</h1>
    <p class="mb-5 text-sm text-fg-muted">{{ $first ? __('You are the first person here, so you become the owner. You can invite your family afterwards.') : __('Free of charge. You can invite your family afterwards; only your household sees your supply.') }}</p>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf
        <x-field name="household" :label="__('Household name')" :placeholder="__('e.g. The Millers')" required maxlength="100" />
        <x-field name="name" :label="__('Your name')" autocomplete="name" required maxlength="100" />
        <x-field name="email" type="email" :label="__('Email')" autocomplete="email" required maxlength="255" />

        <fieldset>
            <legend class="mb-1 text-sm font-medium">{{ __('Who is the supply for?') }}</legend>
            <div class="grid grid-cols-2 gap-3">
                <x-field name="adults" type="number" :label="__('Adults')" value="2" min="1" max="30" required inputmode="numeric" />
                <x-field name="children" type="number" :label="__('Children up to 12')" value="0" min="0" max="30" required inputmode="numeric" />
            </div>
            <p class="mt-1 text-sm text-fg-muted">{{ __('Everyone who lives in the household, including small children. You can change this later.') }}</p>
        </fieldset>

        {{-- Trap for bots: invisible to people and screen readers. --}}
        <div class="hidden" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        @if (! $first)
            <p class="text-sm text-fg-muted">{!! __('How we handle your data is explained in the :link.', ['link' => '<a class="font-medium text-primary underline" href="'.e(route('legal.privacy')).'">'.e(__('Privacy policy')).'</a>']) !!}</p>
        @endif

        <div>
            <x-primary-button>{{ __('Create household') }}</x-primary-button>
            <p class="mt-2 text-center text-sm text-fg-muted">{{ __('We then send you a sign-in link by email right away. You need no password.') }}</p>
        </div>
    </form>

    @unless ($first)
        <a href="{{ route('login') }}" class="mt-5 block text-center text-sm font-medium text-primary underline">{{ __('Already have an account? Sign in') }}</a>
    @endunless
</x-guest-layout>
