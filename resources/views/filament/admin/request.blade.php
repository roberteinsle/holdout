{{-- What the person wrote, inside the dialogs "Send invitation" and "Decline". --}}
<div style="overflow-wrap: anywhere; text-align: start" class="rounded-lg border border-gray-200 p-4 text-sm dark:border-white/10">
    @if ($request->phone)
        <p class="mb-2">{{ __('Phone') }}: {{ $request->phone }}</p>
    @endif
    <p style="white-space: pre-line">{{ $request->message }}</p>
</div>
