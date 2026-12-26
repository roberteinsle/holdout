@php use App\Support\Operator; @endphp
<x-legal-layout title="Legal notice">
    {{ Operator::text('notice', 'intro') }}

    <h2>Information according to § 5 DDG (Germany)</h2>
    @include('legal.contact')

    <h2>About this service</h2>
    <p>Holdout is free of charge and helps with planning a private emergency supply. The amounts are based on figures of the German Federal Office for Agriculture and Food (BLE) and are guide values. They do not replace the instructions of the authorities in an emergency. Holdout is not a service of a public authority.</p>

    {{ Operator::text('notice', 'extra') }}
</x-legal-layout>
