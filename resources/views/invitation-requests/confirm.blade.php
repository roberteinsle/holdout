<x-guest-layout :title="__('Request an invitation')">
    @if ($request)
        <h1 class="mb-2 text-lg font-semibold">{{ __('Confirm email address') }}</h1>
        <p class="mb-6 text-fg-muted [overflow-wrap:anywhere]">{{ __('Request by :name (:email). Tap the button to pass it on.', ['name' => $request->name(), 'email' => $request->email]) }}</p>
        <form method="POST" action="{{ route('invitation-request.confirm.store', $token) }}">
            @csrf
            <x-primary-button>{{ __('Confirm') }}</x-primary-button>
        </form>
    @else
        <h1 class="mb-2 text-lg font-semibold">{{ __('This link no longer works') }}</h1>
        <p class="text-fg-muted">{{ __('If you have already confirmed your address, there is nothing left to do. Otherwise, please send your request again.') }}</p>
        <a href="{{ route('invitation-request') }}" class="mt-6 inline-block text-sm font-medium text-primary underline">{{ __('Request an invitation') }}</a>
    @endif
</x-guest-layout>
