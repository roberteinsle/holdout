<x-guest-layout :title="__('Request an invitation')">
    <h1 class="mb-2 text-lg font-semibold">{{ __('Please confirm your email address') }}</h1>
    <p class="text-fg-muted">{{ __('We have sent you an email with a link. Your request is only passed on once you have confirmed it. Please also check your spam folder.') }}</p>
    <p class="mt-3 text-sm text-fg-muted">{{ __('If you have already confirmed a request, you do not get another email.') }}</p>
    <a href="{{ url('/') }}" class="mt-6 inline-block text-sm font-medium text-primary underline">{{ __('Back to the start page') }}</a>
</x-guest-layout>
