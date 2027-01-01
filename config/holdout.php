<?php

return [

    /*
    | Off (default): one household per installation. The first person registers,
    | everyone else joins by invitation. On: a public installation with a landing
    | page and many households; each household only ever sees its own data. Who can
    | create one (everyone, by invitation only, nobody) is chosen in the admin area
    | and starts with "by invitation only".
    */
    'open_registration' => (bool) env('HOLDOUT_OPEN_REGISTRATION', false),

    /*
    | Who may open the admin area (/verwaltung): the email addresses of accounts,
    | separated by commas. Empty (default): nobody.
    */
    'admin_emails' => array_values(array_filter(array_map(
        fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('HOLDOUT_ADMIN_EMAIL', '')),
    ))),

    /*
    | Who runs the installation: shown in the legal notice, the terms of use and the privacy policy.
    | A public installation only works when name, address, email, hosting and mail
    | provider are filled in. Separate the lines of an address with "|".
    */
    'operator' => [
        'name' => env('HOLDOUT_OPERATOR_NAME'),
        'address' => env('HOLDOUT_OPERATOR_ADDRESS'),
        'email' => env('HOLDOUT_OPERATOR_EMAIL'),
        'phone' => env('HOLDOUT_OPERATOR_PHONE'),
        'hosting' => env('HOLDOUT_HOSTING_PROVIDER'),
        'mail_provider' => env('HOLDOUT_MAIL_PROVIDER'),
    ],

    // Link to the source code in the footer of the landing page (and for Open Food Facts).
    'source_url' => env('HOLDOUT_SOURCE_URL'),

    // How long database backups are kept, as stated in the privacy policy.
    'backup_days' => (int) env('HOLDOUT_BACKUP_DAYS', 30),

];
