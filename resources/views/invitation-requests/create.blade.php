<x-guest-layout :title="__('Request an invitation')">
    <h1 class="mb-1 text-lg font-semibold">{{ __('Request an invitation') }}</h1>
    <p class="mb-5 text-sm text-fg-muted">{{ __('You get the invitation by email, with a link to create your account. Free of charge.') }}</p>

    <form method="POST" action="{{ route('invitation-request.store') }}" class="space-y-4">
        @csrf
        <x-field name="first_name" :label="__('First name')" autocomplete="given-name" required maxlength="100" />
        <x-field name="last_name" :label="__('Last name')" autocomplete="family-name" required maxlength="100" />
        <x-field name="email" type="email" :label="__('Email')" autocomplete="email" required maxlength="255" />
        <x-field name="phone" type="tel" :label="__('Phone (optional)')" autocomplete="tel" maxlength="50" />
        <label class="block">
            <span class="mb-1 block text-sm font-medium">{{ __('How do you know :name?', ['name' => $operator]) }}</span>
            <textarea name="message" rows="4" required maxlength="1000" class="block w-full rounded-lg border border-line bg-page px-3 py-3 text-base text-fg focus:border-primary focus:ring-2 focus:ring-primary/30 focus:outline-none">{{ old('message') }}</textarea>
            @error('message')
                <span class="mt-1 block text-sm text-danger">{{ $message }}</span>
            @enderror
        </label>

        {{-- Trap for bots: invisible to people and screen readers. --}}
        <div class="hidden" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <p class="text-sm text-fg-muted">{!! __('How we handle your data is explained in the :link.', ['link' => '<a class="font-medium text-primary underline" href="'.e(route('legal.privacy')).'">'.e(__('Privacy policy')).'</a>']) !!}</p>

        <x-primary-button :busy="__('Sending …')">{{ __('Send request') }}</x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="mt-5 block text-center text-sm font-medium text-primary underline">{{ __('Already have an account? Sign in') }}</a>
</x-guest-layout>
