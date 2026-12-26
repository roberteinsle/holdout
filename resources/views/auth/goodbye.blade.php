<x-guest-layout :title="__('Account deleted')">
    <h1 class="mb-2 text-lg font-semibold">{{ __('Account deleted') }}</h1>
    <p class="text-fg-muted">{{ __('Your data has been deleted, including the offline copy on this device. On other devices, remove the app and delete the saved website data. Backups are overwritten after a while.') }}</p>
    <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-medium text-primary underline">{{ __('Go to sign-in') }}</a>
</x-guest-layout>
