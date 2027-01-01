<x-mail::message>
# {{ __('Please confirm your email address') }}

{{ __('Hello :name,', ['name' => $name]) }}

{{ __('You asked for an invitation to :app. Please confirm that this email address belongs to you. Only then is your request passed on.', ['app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('Confirm email address') }}
</x-mail::button>

{{ __('The link is valid for :days days and works once.', ['days' => $days]) }}

{{ __('If you did not ask for this, you can ignore this email.') }}
</x-mail::message>
