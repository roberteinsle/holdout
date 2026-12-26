<?php

return [

    /*
    | Off (default): one household per installation. The first person registers,
    | everyone else joins by invitation. On: anyone can register and create their
    | own household; each household only ever sees its own data.
    */
    'open_registration' => (bool) env('HOLDOUT_OPEN_REGISTRATION', false),

];
