<x-guest-layout :title="__('Request an invitation')">
    <h1 class="mb-2 text-lg font-semibold">{{ __('Thank you for your request') }}</h1>
    <p class="text-fg-muted">{{ __('Your email address is confirmed. You get the link for your invitation as soon as :operator has approved it.', ['operator' => $operator]) }}</p>
    <a href="{{ url('/') }}" class="mt-6 inline-block text-sm font-medium text-primary underline">{{ __('Back to the start page') }}</a>
</x-guest-layout>
