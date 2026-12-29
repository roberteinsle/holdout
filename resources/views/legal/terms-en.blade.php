@php
    use App\Support\Operator;
    use App\Support\Registration;
@endphp
<x-legal-layout title="Terms of use">
    {{ Operator::text('terms', 'intro') }}

    <h2>What this is about</h2>
    <p>These terms apply between you and the operator of this Holdout installation:</p>
    @include('legal.contact')
    <p>Holdout helps you plan and manage your household's private emergency supply. It is free of charge. There are no subscriptions and no paid features. If you choose to connect your own OpenRouter account, you pay for its use directly to OpenRouter.</p>

    <h2>Your account</h2>
    <ul>
        <li>You must be at least {{ Registration::MINIMUM_AGE }} years old. If you are not of legal age yet, you need the consent of your parents or guardians.</li>
        <li>Use an email address that belongs to you. You sign in with it.</li>
        <li>Keep your sign-in methods secret and do not pass on sign-in links.</li>
        <li>Only invite people to your household who may see your supply and are at least {{ Registration::MINIMUM_AGE }} years old.</li>
    </ul>

    <h2>Your content</h2>
    <p>What you enter and upload stays yours. We store and show it only to make the app work for your household. Only upload photos you are allowed to use.</p>

    <h2>What is not allowed</h2>
    <ul>
        <li>storing or spreading unlawful content</li>
        <li>accessing the data of other households, or trying to</li>
        <li>disrupting the service, for example with automated mass requests or mass registrations</li>
        <li>sending invitations to people who do not want them</li>
    </ul>

    <h2>Amounts and advice are guide values</h2>
    <p>The recommended amounts are based on figures from public authorities and are guide values. They do not take illnesses, allergies or special diets into account. Product data for barcodes comes from Open Food Facts and can be wrong, and so can details that an AI model reads from your photos. Always check the best-before date and the contents on the product itself. In an emergency, follow the instructions of the authorities.</p>

    <h2>Availability</h2>
    <p>We run Holdout with care but cannot promise that the app is available at all times. Do not rely on the website in an emergency: print the emergency copy and download your data from time to time.</p>

    <h2>Ending and blocking</h2>
    <ul>
        <li>You can delete your account on your profile page at any time, without notice. As an owner you can also delete the whole household there.</li>
        <li>We can block or delete an account or a household that breaks these terms. Where reasonable, we point it out first.</li>
        <li>We can shut down the service with at least 30 days' notice. We then tell you by email, so that you can download your data.</li>
    </ul>

    <h2>Liability</h2>
    <p>We are liable without limit for intent and gross negligence, for injury to life, body or health, and under the German Product Liability Act. For slight negligence we are liable only if we breach an essential duty, and only for the foreseeable, typical damage. Essential duties are those without which the app cannot be used as agreed and which you may rely on. Otherwise, liability for slight negligence is excluded.</p>

    <h2>Changes and law</h2>
    <p>New terms apply to everyone who registers after the change. For existing accounts they apply only if you agree.</p>
    <p>German law applies. Mandatory consumer rights of the country you live in remain unaffected.</p>
    <p>How we handle your data is explained in the <a href="{{ route('legal.privacy') }}">privacy policy</a>.</p>

    {{ Operator::text('terms', 'extra') }}
</x-legal-layout>
