<x-mail::message>
# {{ __('New request for an invitation') }}

{{ __(':name would like to use :app. Read the request and decide in the admin area.', ['name' => $name, 'app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('View request') }}
</x-mail::button>
</x-mail::message>
