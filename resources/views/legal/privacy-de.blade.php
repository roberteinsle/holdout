@php
    use App\Console\Commands\Cleanup;
    use App\Models\Invitation;
    use App\Models\InvitationRequest;
    use App\Models\LoginToken;
    use App\Support\Operator;
    use App\Support\Registration;
@endphp
<x-legal-layout title="Datenschutzerklärung">
    {{ Operator::text('privacy', 'intro') }}

    <h2>Verantwortlich</h2>
    @include('legal.contact')

    <h2>Kurz gesagt</h2>
    <p>Holdout speichert nur, was für die App nötig ist. Es gibt keine Werbung, keine Statistik über dein Verhalten und keine Weitergabe zu Werbezwecken. Du kannst deine Daten jederzeit herunterladen und dein Konto selbst löschen.</p>

    <h2>Welche Daten wir verarbeiten und warum</h2>
    <ul>
        <li><strong>Konto:</strong> Name, E-Mail-Adresse, Sprache und deine Anmeldearten (öffentlicher Schlüssel deiner Passkeys, verschlüsseltes Geheimnis der Authenticator-App). Wir brauchen sie, damit du dich anmelden kannst.</li>
        @if (config('services.openrouter.enabled'))
            <li><strong>Ausfüllen aus Fotos (freiwillig):</strong> Wenn du dein eigenes OpenRouter-Konto verbindest, speichern wir deinen API-Schlüssel verschlüsselt, das gewählte Modell und den Zeitpunkt deiner Einwilligung. Andere in deinem Haushalt sehen das nicht.</li>
        @endif
        <li><strong>Haushalt und Vorrat:</strong> Name und Größe des Haushalts, Produkte, Fotos, Haltbarkeitsdaten, Lagerorte, Ausrüstung, Notizen und der Verlauf mit dem Namen der Person, die etwas geändert hat. Das ist der Inhalt der App. Alle Personen in deinem Haushalt sehen diese Daten und die Namen und E-Mail-Adressen der anderen.</li>
        <li><strong>Verwaltung:</strong> Um den Dienst zu betreiben und Missbrauch zu stoppen, sehen wir Namen und E-Mail-Adressen der Konten, den Namen des Haushalts und wann er angelegt wurde. Wir können Konten sperren oder löschen. Die Verwaltung zeigt euren Vorrat nicht an.</li>
        <li><strong>Einladungen:</strong> E-Mail-Adresse und, falls angegeben, der Name der eingeladenen Person. Wir verschicken damit die Einladung.</li>
        @if (Registration::isPublic())
            <li><strong>Anfrage für eine Einladung:</strong> Vorname, Nachname, E-Mail-Adresse, deine Antwort auf die Frage, woher du uns kennst, die Sprache und, wenn du sie angibst, deine Telefonnummer. Zuerst bestätigst du über einen Link deine E-Mail-Adresse, erst dann bekommen wir die Anfrage. Wir entscheiden damit, ob wir dir eine Einladung schicken, und melden uns bei Rückfragen.</li>
        @endif
        <li><strong>Technische Daten:</strong> IP-Adresse, Browserkennung und Zeitpunkt des Zugriffs, in deiner Sitzung und, wenn ein Fehler auftritt, im Fehlerprotokoll des Servers. Wir brauchen sie, um die App auszuliefern, Fehler zu finden und Missbrauch abzuwehren, zum Beispiel massenhafte Registrierungen.</li>
    </ul>
    <p>Rechtsgrundlage für Konto, Haushalt und Vorrat ist die Nutzung der App, die du mit uns vereinbarst (Art. 6 Abs. 1 Buchst. b DSGVO).@if (Registration::isPublic()) Das gilt auch für deine Anfrage für eine Einladung, mit der du diese Nutzung anbahnst.@endif Für Verwaltung, Einladungen und technische Daten ist es unser berechtigtes Interesse, Familien gemeinsam planen zu lassen und die App sicher zu betreiben (Art. 6 Abs. 1 Buchst. f DSGVO).</p>
    <p>Bitte trage in Notizen und bei der Hausapotheke keine Angaben zu Krankheiten oder anderen besonders sensiblen Dingen ein. Die App braucht sie nicht.</p>

    <h2>Cookies und Speicher auf deinem Gerät</h2>
    <p>Holdout setzt nur technisch notwendige Cookies: für die Sitzung, zum Schutz von Formularen und damit du angemeldet bleibst. Außerdem merkt sich der Browser Einstellungen der Oberfläche, und wenn du angemeldet bist, speichert die App eine Kopie deiner Vorratsliste für den Notfall auf dem Gerät. Dafür ist keine Einwilligung nötig (§ 25 Abs. 2 Nr. 2 TDDDG).</p>

    <h2>Wer die Daten erhält</h2>
    <ul>
        <li><strong>Hosting:</strong> {{ Operator::provider('hosting') }}</li>
        <li><strong>Versand der E-Mails:</strong> {{ Operator::provider('mail_provider') }}</li>
        @if (Operator::get('cloudflare'))
            <li><strong>Cloudflare:</strong> Cloudflare, Inc., 101 Townsend Street, San Francisco, CA 94107, USA. Alle Zugriffe laufen über das Netz von Cloudflare. Es liefert die App aus und wehrt Angriffe ab. Dabei verarbeitet Cloudflare deine IP-Adresse und technische Angaben deines Browsers, kann sie kurz protokollieren und zum Schutz vor Angriffen ein technisch notwendiges Cookie setzen. Rechtsgrundlage ist unser berechtigtes Interesse an einem sicheren Betrieb (Art. 6 Abs. 1 Buchst. f DSGVO).</li>
        @endif
        <li><strong>Open Food Facts:</strong> Wenn du einen unbekannten Barcode scannst, fragt unser Server dort nach dem Produkt. Übertragen wird nur der Barcode, keine Angabe zu dir.</li>
        @if (config('services.openrouter.enabled'))
            <li><strong>OpenRouter:</strong> Nur wenn du dein eigenes OpenRouter-Konto verbunden hast und „Aus Fotos ausfüllen“ benutzt. Dann sendet unser Server die dafür aufgenommenen Fotos mit deinem Schlüssel an OpenRouter, Inc. (USA) und von dort an den Anbieter des Modells, das du gewählt hast. Name, E-Mail-Adresse und Vorrat senden wir nicht mit. Wir verlangen dabei Anbieter, die Anfragen nicht speichern und nicht zum Training verwenden. Für dein Konto dort gelten die Bedingungen und die <a href="https://openrouter.ai/privacy" rel="noopener">Datenschutzerklärung von OpenRouter</a>. Rechtsgrundlage ist deine Einwilligung, auch für die Übermittlung in die USA und in das Land des Anbieters, in denen der Datenschutz schwächer sein kann als in der EU (Art. 6 Abs. 1 Buchst. a und Art. 49 Abs. 1 Buchst. a DSGVO). Du widerrufst sie, indem du den Schlüssel auf deiner Profilseite entfernst. Was bis dahin geschah, bleibt rechtmäßig.</li>
        @endif
    </ul>
    <p>Die Anbieter für Hosting{{ Operator::get('cloudflare') ? ', Auslieferung' : '' }} und E-Mail-Versand verarbeiten die Daten nur in unserem Auftrag und nach unserer Weisung (Art. 28 DSGVO). Gelangen dabei Daten in Länder außerhalb der EU und des Europäischen Wirtschaftsraums, dann nur auf Grundlage eines Angemessenheitsbeschlusses der EU-Kommission oder der EU-Standardvertragsklauseln (Art. 45 und 46 DSGVO).</p>

    <h2>Wie lange wir Daten speichern</h2>
    <ul>
        <li>Konto, Haushalt und Vorrat: bis du sie löschst.</li>
        @if (config('services.openrouter.enabled'))
            <li>OpenRouter-Schlüssel: bis du ihn entfernst oder dein Konto löschst. Fotos zum Auslesen löschen wir gleich nach dem Auslesen, abgebrochene spätestens nach zwei Tagen. Nur das Foto der Vorderseite bleibt als Produktfoto, wenn noch keins da ist.</li>
        @endif
        <li>Konten, deren E-Mail-Adresse nicht bestätigt wurde: {{ Cleanup::UNCONFIRMED_DAYS }} Tage.</li>
        <li>Anmeldelinks: gültig für {{ LoginToken::LIFETIME_MINUTES }} Minuten, danach werden sie spätestens am nächsten Tag gelöscht.</li>
        <li>Einladungen: gültig für {{ Invitation::LIFETIME_DAYS }} Tage, {{ Cleanup::INVITATION_DAYS }} Tage nach dem Ablauf werden sie gelöscht.</li>
        @if (Registration::isPublic())
            <li>Anfragen für eine Einladung: ohne Bestätigung der E-Mail-Adresse {{ InvitationRequest::CONFIRMATION_DAYS }} Tage, sonst bis wir entschieden haben. Abgelehnte Anfragen löschen wir nach {{ Cleanup::REQUEST_DAYS }} Tagen, angenommene, sobald dein Konto besteht, und nicht genutzte {{ Cleanup::REQUEST_DAYS }} Tage nach Ablauf der Einladung.</li>
        @endif
        <li>Sitzungen: bis kurz nach ihrem Ablauf.</li>
        <li>Serverprotokolle: Wir protokollieren Zugriffe nicht mit IP-Adressen. Fehlermeldungen können eine IP-Adresse enthalten. Sie werden überschrieben, sobald das Protokoll seine Höchstgröße erreicht, und bei jeder Aktualisierung der App gelöscht.</li>
        <li>Sicherungen der Datenbank: {{ Operator::get('backup_days') }} Tage. So lange können gelöschte Daten dort noch enthalten sein.</li>
    </ul>

    <h2>Deine Rechte</h2>
    <p>Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung und Übertragung deiner Daten. Vieles davon erledigst du selbst auf deiner Profilseite: Daten herunterladen, Namen ändern, Konto oder Haushalt löschen. Für alles andere genügt eine E-Mail an die Adresse oben.</p>
    <p><strong>Widerspruch:</strong> Gegen die Verarbeitung auf Grundlage unseres berechtigten Interesses kannst du jederzeit aus Gründen widersprechen, die sich aus deiner besonderen Situation ergeben (Art. 21 DSGVO).</p>
    <p>Du kannst dich außerdem bei einer Datenschutzaufsichtsbehörde beschweren, zum Beispiel an deinem Wohnort.</p>
    <p>Name und E-Mail-Adresse sind für die Nutzung erforderlich, ohne sie können wir kein Konto anlegen. Automatisierte Entscheidungen oder Profiling gibt es nicht.</p>

    {{ Operator::text('privacy', 'extra') }}
</x-legal-layout>
