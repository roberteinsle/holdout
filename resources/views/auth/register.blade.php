<x-guest-layout :title="__('Set up your household')">
    <h1 class="mb-1 text-lg font-semibold">{{ __('Set up your household') }}</h1>
    <p class="mb-5 text-sm text-fg-muted">{{ $first ? __('You are the first person here, so you become the owner. You can invite your family afterwards.') : __('Free of charge. You can invite your family afterwards; only your household sees your supply.') }}</p>

    <form method="POST" action="{{ $invitation ? route('register.invited.store', $token) : route('register.store') }}" class="space-y-4">
        @csrf
        <x-field name="household" :label="__('Household name')" :placeholder="__('e.g. The Millers')" required maxlength="100" />
        <x-field name="name" :label="__('Your name')" :value="$invitation?->name()" autocomplete="name" required maxlength="100" />
        @if ($invitation)
            <p class="text-sm [overflow-wrap:anywhere]"><span class="mb-1 block font-medium">{{ __('Email') }}</span>{{ $invitation->email }}</p>
        @else
            <x-field name="email" type="email" :label="__('Email')" autocomplete="email" required maxlength="255" />
        @endif

        <fieldset>
            <legend class="mb-1 text-sm font-medium">{{ __('Who is the supply for?') }}</legend>
            <div class="grid grid-cols-2 gap-3">
                <x-field name="adults" type="number" :label="__('Adults')" value="2" min="1" max="30" required inputmode="numeric" />
                <x-field name="children" type="number" :label="__('Children up to 12')" value="0" min="0" max="30" required inputmode="numeric" />
            </div>
            <p class="mt-1 text-sm text-fg-muted">{{ __('Everyone who lives in the household, including small children. You can change this later.') }}</p>
        </fieldset>

        @unless ($invitation)
            {{-- Trap for bots: invisible to people and screen readers. --}}
            <div class="hidden" aria-hidden="true">
                <input type="text" name="website" tabindex="-1" autocomplete="off">
            </div>
        @endunless

        @include('partials.agreement')

        <div>
            <x-primary-button>{{ __('Create household') }}</x-primary-button>
            @unless ($invitation)
                <p class="mt-2 text-center text-sm text-fg-muted">{{ __('We then send you a sign-in link by email right away. You need no password.') }}</p>
            @endunless
        </div>
    </form>

    @unless ($first || $invitation)
        <a href="{{ route('login') }}" class="mt-5 block text-center text-sm font-medium text-primary underline">{{ __('Already have an account? Sign in') }}</a>
    @endunless
</x-guest-layout>
