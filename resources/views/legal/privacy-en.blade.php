@php
    use App\Console\Commands\Cleanup;
    use App\Models\Invitation;
    use App\Models\InvitationRequest;
    use App\Models\LoginToken;
    use App\Support\Operator;
    use App\Support\Registration;
@endphp
<x-legal-layout title="Privacy policy">
    {{ Operator::text('privacy', 'intro') }}

    <h2>Controller</h2>
    @include('legal.contact')

    <h2>In short</h2>
    <p>Holdout stores only what the app needs. There are no ads, no statistics about your behaviour and no sharing for advertising. You can download your data and delete your account yourself at any time.</p>

    <h2>What data we process and why</h2>
    <ul>
        <li><strong>Account:</strong> name, email address, language and your sign-in methods (public key of your passkeys, encrypted secret of the authenticator app). We need them so you can sign in.</li>
        @if (config('services.openrouter.enabled'))
            <li><strong>Filling in from photos (optional):</strong> if you connect your own OpenRouter account, we store your API key in encrypted form, the model you chose and the time of your consent. Others in your household do not see this.</li>
        @endif
        <li><strong>Household and supply:</strong> name and size of the household, products, photos, best-before dates, storage locations, equipment, notes and the history with the name of the person who changed something. This is the content of the app. Everyone in your household sees this data and the names and email addresses of the others.</li>
        <li><strong>Administration:</strong> to run the service and stop abuse, we see the names and email addresses of the accounts, the name of the household and when it was created. We can block or delete accounts. The administration does not show your supply.</li>
        <li><strong>Invitations:</strong> email address and, if given, the name of the invited person. We use them to send the invitation.</li>
        @if (Registration::isPublic())
            <li><strong>Request for an invitation:</strong> first name, last name, email address, your answer to how you know us, the language and, if you give it, your phone number. You first confirm your email address with a link; only then do we receive the request. We use them to decide whether we send you an invitation and to get back to you with questions.</li>
        @endif
        <li><strong>Technical data:</strong> IP address, browser identification and time of access, in your session and, when an error occurs, in the server's error log. We need them to deliver the app, find errors and prevent abuse such as mass registrations.</li>
    </ul>
    <p>The legal basis for account, household and supply is the use of the app that you agree on with us (Art. 6(1)(b) GDPR).@if (Registration::isPublic()) This also covers your request for an invitation, which is the first step towards it.@endif For administration, invitations and technical data it is our legitimate interest in letting families plan together and in running the app securely (Art. 6(1)(f) GDPR).</p>
    <p>Please do not enter details about illnesses or other particularly sensitive matters in notes or the home pharmacy. The app does not need them.</p>

    <h2>Cookies and storage on your device</h2>
    <p>Holdout sets only technically necessary cookies: for the session, to protect forms and to keep you signed in. The browser also remembers settings of the interface, and when you are signed in, the app stores a copy of your supply list on the device for emergencies. This does not require consent (section 25(2) no. 2 TDDDG, Germany).</p>

    <h2>Who receives the data</h2>
    <ul>
        <li><strong>Hosting:</strong> {{ Operator::provider('hosting') }}</li>
        <li><strong>Sending emails:</strong> {{ Operator::provider('mail_provider') }}</li>
        @if (Operator::get('cloudflare'))
            <li><strong>Cloudflare:</strong> Cloudflare, Inc., 101 Townsend Street, San Francisco, CA 94107, USA. All requests pass through Cloudflare's network, which delivers the app and fends off attacks. Cloudflare processes your IP address and technical details of your browser, can log them for a short time and can set a technically necessary cookie to protect against attacks. The legal basis is our legitimate interest in secure operation (Art. 6(1)(f) GDPR).</li>
        @endif
        <li><strong>Open Food Facts:</strong> when you scan an unknown barcode, our server asks for the product there. Only the barcode is sent, nothing about you.</li>
        @if (config('services.openrouter.enabled'))
            <li><strong>OpenRouter:</strong> only if you have connected your own OpenRouter account and use "Fill in from photos". Our server then sends the photos taken for this with your key to OpenRouter, Inc. (USA), which passes them on to the provider of the model you chose. We do not send your name, email address or supply. We require providers that do not store requests or use them for training. Your account there is subject to the terms and the <a href="https://openrouter.ai/privacy" rel="noopener">privacy policy of OpenRouter</a>. The legal basis is your consent, also for the transfer to the USA and to the provider's country, where data protection can be weaker than in the EU (Art. 6(1)(a) and Art. 49(1)(a) GDPR). You withdraw it by removing the key on your profile page. What happened until then remains lawful.</li>
        @endif
    </ul>
    <p>The providers for hosting{{ Operator::get('cloudflare') ? ', delivery' : '' }} and sending emails process the data only on our behalf and on our instructions (Art. 28 GDPR). If data reaches countries outside the EU and the European Economic Area, this happens only on the basis of an adequacy decision of the European Commission or the EU standard contractual clauses (Art. 45 and 46 GDPR).</p>

    <h2>How long we store data</h2>
    <ul>
        <li>Account, household and supply: until you delete them.</li>
        @if (config('services.openrouter.enabled'))
            <li>OpenRouter key: until you remove it or delete your account. We delete photos taken for reading right after they were read, and abandoned ones after two days at the latest. Only the photo of the front stays as the product photo if there is none yet.</li>
        @endif
        <li>Accounts whose email address was not confirmed: {{ Cleanup::UNCONFIRMED_DAYS }} days.</li>
        <li>Sign-in links: valid for {{ LoginToken::LIFETIME_MINUTES }} minutes, then deleted by the next day at the latest.</li>
        <li>Invitations: valid for {{ Invitation::LIFETIME_DAYS }} days, deleted {{ Cleanup::INVITATION_DAYS }} days after they expire.</li>
        @if (Registration::isPublic())
            <li>Requests for an invitation: {{ InvitationRequest::CONFIRMATION_DAYS }} days if the email address is not confirmed, otherwise until we have decided. We delete declined requests after {{ Cleanup::REQUEST_DAYS }} days, accepted ones as soon as your account exists, and unused ones {{ Cleanup::REQUEST_DAYS }} days after the invitation expired.</li>
        @endif
        <li>Sessions: until shortly after they expire.</li>
        <li>Server logs: we do not log visits with IP addresses. Error messages can contain an IP address. They are overwritten once the log reaches its maximum size and deleted with every update of the app.</li>
        <li>Database backups: {{ Operator::get('backup_days') }} days. Deleted data can still be contained in them for that long.</li>
    </ul>

    <h2>Your rights</h2>
    <p>You have the right to access, rectification, erasure, restriction of processing and portability of your data. You can do much of this yourself on your profile page: download data, change your name, delete your account or household. For everything else, send an email to the address above.</p>
    <p><strong>Objection:</strong> you can object at any time, on grounds relating to your particular situation, to processing based on our legitimate interest (Art. 21 GDPR).</p>
    <p>You can also lodge a complaint with a data protection supervisory authority, for example where you live.</p>
    <p>Name and email address are required; without them we cannot create an account. There is no automated decision-making or profiling.</p>

    {{ Operator::text('privacy', 'extra') }}
</x-legal-layout>
