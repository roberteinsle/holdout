<x-mail::message>
# {{ __('Your invitation to :app', ['app' => config('app.name')]) }}

{{ __('Hello :name,', ['name' => $name]) }}

{{ __('You asked for an invitation, and here it is. Use the button to create your account and your household.') }}

<x-mail::button :url="$url">
{{ __('Create household') }}
</x-mail::button>

{{ __('The link is valid for :days days and works once.', ['days' => $days]) }}

{{ __('If you did not ask for this, you can ignore this email.') }}
</x-mail::message>
