<x-guest-layout :title="__('Invitation')">
    @if ($hasAccount)
        <h1 class="mb-2 text-lg font-semibold">{{ __('You already have an account') }}</h1>
        <p class="text-fg-muted">{{ __('Sign in with your email address. You do not need this invitation any more.') }}</p>
    @else
        <h1 class="mb-2 text-lg font-semibold">{{ __('This invitation no longer works') }}</h1>
        <p class="text-fg-muted">{{ __('It may have expired or already been used. Ask for a new invitation.') }}</p>
    @endif
    <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-medium text-primary underline">{{ __('Go to sign-in') }}</a>
</x-guest-layout>
