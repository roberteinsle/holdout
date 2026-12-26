@if (\App\Support\Operator::isComplete())
    {{-- Inline styles: this part is used with the guest pages' styles and with the Filament theme. --}}
    <nav style="display: flex; justify-content: center; gap: 1.5rem; padding: 1.5rem; font-size: .875rem" aria-label="{{ __('Legal') }}">
        <a style="text-decoration: underline" href="{{ route('legal.notice') }}">{{ __('Legal notice') }}</a>
        <a style="text-decoration: underline" href="{{ route('legal.privacy') }}">{{ __('Privacy policy') }}</a>
    </nav>
@endif
