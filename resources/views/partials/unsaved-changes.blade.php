{{-- Asked before a link leaves a form with unsaved entries, see resources/js/unsaved-changes.js. --}}
<dialog id="hd-unsaved-changes" aria-labelledby="hd-unsaved-changes-title" aria-describedby="hd-unsaved-changes-text"
    class="hd-dialog">
    <h2 id="hd-unsaved-changes-title">{{ __('Leave without saving?') }}</h2>
    <p id="hd-unsaved-changes-text">{{ __('What you entered on this page is not saved yet and will be lost.') }}</p>
    <form method="dialog">
        <x-filament::button type="submit" value="stay" color="gray" autofocus>{{ __('Keep editing') }}</x-filament::button>
        <x-filament::button type="submit" value="leave" color="danger">{{ __('Leave without saving') }}</x-filament::button>
    </form>
</dialog>
@vite('resources/js/unsaved-changes.js')
