{{-- Above the button that creates an account (registration, invitation). Without the operator's details there are no legal pages. --}}
@if (\App\Support\Operator::isComplete())
    @php $link = fn (string $page, string $label): string => '<a class="font-medium text-primary underline" href="'.e(route("legal.{$page}")).'">'.e($label).'</a>'; @endphp
    <div class="space-y-2 text-sm text-fg-muted">
        <p>{!! __('By continuing, you accept the :link and confirm that you are at least :age years old.', ['link' => $link('terms', __('Terms of use')), 'age' => \App\Support\Registration::MINIMUM_AGE]) !!}</p>
        <p>{!! __('How we handle your data is explained in the :link.', ['link' => $link('privacy', __('Privacy policy'))]) !!}</p>
    </div>
@endif
