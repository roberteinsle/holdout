<x-mail::message>
# {{ __('Thank you for your request') }}

{{ __('Hello :name,', ['name' => $name]) }}

{{ __('Your email address is confirmed. You get the link for your invitation as soon as :operator has approved it.', ['operator' => $operator]) }}
</x-mail::message>
