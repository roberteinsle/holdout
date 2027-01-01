<x-guest-layout :title="__('Request an invitation')">
    <h1 class="mb-2 text-lg font-semibold">{{ __('Thank you, your request has arrived') }}</h1>
    <p class="text-fg-muted">{{ __('If you receive an invitation, it comes by email with a link to create your account. Please also check your spam folder.') }}</p>
    <a href="{{ url('/') }}" class="mt-6 inline-block text-sm font-medium text-primary underline">{{ __('Back to the start page') }}</a>
</x-guest-layout>
