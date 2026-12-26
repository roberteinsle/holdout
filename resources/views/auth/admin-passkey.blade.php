<x-guest-layout :title="__('Administration')">
    <h1 class="mb-2 text-lg font-semibold">{{ __('Administration') }}</h1>

    @if ($hasPasskey)
        <p class="mb-6 text-fg-muted">{{ __('Confirm with your passkey. You stay signed in to the app.') }}</p>
        <x-primary-button type="button" data-passkey-confirm>{{ __('Continue with passkey') }}</x-primary-button>
        <p data-passkey-error hidden class="mt-3 text-sm text-danger">{{ __('That did not work. Please try again.') }}</p>
        <p data-passkey-unsupported hidden class="mt-3 text-sm text-danger">{{ __('This browser does not support passkeys.') }}</p>
    @else
        <p class="mb-6 text-fg-muted">{{ __('The administration only opens with a passkey. Set one up on your profile page first.') }}</p>
        <a href="{{ $profileUrl }}" class="block w-full rounded-lg bg-primary px-4 py-3 text-center text-base font-semibold text-on-primary hover:bg-primary-hover">{{ __('Go to profile') }}</a>
    @endif

    <a href="{{ url('/') }}" class="mt-5 block text-center text-sm font-medium text-primary underline">{{ __('Back to the app') }}</a>
</x-guest-layout>
