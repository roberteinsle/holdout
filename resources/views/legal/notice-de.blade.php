@php use App\Support\Operator; @endphp
<x-legal-layout title="Impressum">
    {{ Operator::text('notice', 'intro') }}

    <h2>Angaben gemäß § 5 DDG</h2>
    @include('legal.contact')

    <h2>Zu diesem Angebot</h2>
    <p>Holdout ist kostenlos und dient der privaten Vorratsplanung. Die Mengen beruhen auf Angaben der Bundesanstalt für Landwirtschaft und Ernährung (BLE) und sind Richtwerte. Sie ersetzen keine Hinweise der Behörden in einem Notfall. Holdout ist kein Angebot einer Behörde.</p>

    {{ Operator::text('notice', 'extra') }}
</x-legal-layout>
