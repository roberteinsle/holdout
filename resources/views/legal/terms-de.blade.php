@php
    use App\Support\Operator;
    use App\Support\Registration;
@endphp
<x-legal-layout title="Nutzungsbedingungen">
    {{ Operator::text('terms', 'intro') }}

    <h2>Worum es geht</h2>
    <p>Diese Bedingungen gelten zwischen dir und dem Betreiber dieser Installation von Holdout:</p>
    @include('legal.contact')
    <p>Holdout hilft dir, den privaten Notvorrat deines Haushalts zu planen und zu verwalten. Die Nutzung ist kostenlos. Es gibt keine Abos und keine kostenpflichtigen Funktionen. Wenn du freiwillig dein eigenes OpenRouter-Konto verbindest, bezahlst du dessen Nutzung direkt bei OpenRouter.</p>

    <h2>Dein Konto</h2>
    <ul>
        <li>Du musst mindestens {{ Registration::MINIMUM_AGE }} Jahre alt sein. Bist du noch nicht volljährig, brauchst du das Einverständnis deiner Eltern oder Sorgeberechtigten.</li>
        <li>Gib eine E-Mail-Adresse an, die dir gehört. Darüber meldest du dich an.</li>
        <li>Halte deine Anmeldearten geheim und gib Anmeldelinks nicht weiter.</li>
        <li>Lade nur Personen in deinen Haushalt ein, die euren Vorrat sehen dürfen und mindestens {{ Registration::MINIMUM_AGE }} Jahre alt sind.</li>
    </ul>

    <h2>Deine Inhalte</h2>
    <p>Was du einträgst und hochlädst, bleibt deins. Wir speichern und zeigen es nur, damit die App für deinen Haushalt funktioniert. Lade nur Fotos hoch, die du verwenden darfst.</p>

    <h2>Was nicht erlaubt ist</h2>
    <ul>
        <li>rechtswidrige Inhalte speichern oder verbreiten</li>
        <li>auf Daten anderer Haushalte zugreifen oder es versuchen</li>
        <li>den Betrieb stören, zum Beispiel durch automatisierte Massenanfragen oder massenhafte Registrierungen</li>
        <li>Einladungen an Personen schicken, die das nicht möchten</li>
    </ul>

    <h2>Mengen und Hinweise sind Richtwerte</h2>
    <p>Die empfohlenen Mengen beruhen auf Angaben von Behörden und sind Richtwerte. Sie berücksichtigen keine Krankheiten, Allergien oder besondere Ernährung. Produktdaten zu Barcodes stammen von Open Food Facts und können falsch sein, ebenso Angaben, die ein KI-Modell aus deinen Fotos liest. Prüfe deshalb Haltbarkeit und Inhalt immer am Produkt selbst. In einem Notfall gelten die Hinweise der Behörden.</p>

    <h2>Verfügbarkeit</h2>
    <p>Wir betreiben Holdout sorgfältig, können aber nicht zusagen, dass die App jederzeit erreichbar ist. Verlass dich in einem Notfall nicht auf die Webseite: Drucke die Notfallkopie aus und lade deine Daten ab und zu herunter.</p>

    <h2>Beenden und sperren</h2>
    <ul>
        <li>Du kannst dein Konto jederzeit ohne Frist auf deiner Profilseite löschen. Als Admin kannst du dort auch den ganzen Haushalt löschen.</li>
        <li>Wir können ein Konto oder einen Haushalt sperren oder löschen, wenn gegen diese Bedingungen verstoßen wird. Wenn es zumutbar ist, weisen wir vorher darauf hin.</li>
        <li>Wir können den Dienst mit einer Frist von mindestens 30 Tagen einstellen. Wir sagen dir dann per E-Mail Bescheid, damit du deine Daten herunterladen kannst.</li>
    </ul>

    <h2>Haftung</h2>
    <p>Wir haften unbeschränkt bei Vorsatz und grober Fahrlässigkeit, bei Schäden an Leben, Körper oder Gesundheit und nach dem Produkthaftungsgesetz. Bei einfacher Fahrlässigkeit haften wir nur, wenn wir eine wesentliche Pflicht verletzen, und nur für den vorhersehbaren, typischen Schaden. Wesentlich sind Pflichten, ohne die die App nicht wie vereinbart genutzt werden kann und auf die du vertrauen darfst. Im Übrigen ist die Haftung bei einfacher Fahrlässigkeit ausgeschlossen.</p>

    <h2>Änderungen und Recht</h2>
    <p>Neue Bedingungen gelten für alle, die sich danach registrieren. Für bestehende Konten gelten sie nur, wenn du zustimmst.</p>
    <p>Es gilt deutsches Recht. Zwingende Verbraucherrechte des Landes, in dem du lebst, bleiben bestehen.</p>
    <p>Wie wir mit deinen Daten umgehen, steht in der <a href="{{ route('legal.privacy') }}">Datenschutzerklärung</a>.</p>

    {{ Operator::text('terms', 'extra') }}
</x-legal-layout>
