<?php
return [
    'name'     => getenv('APP_NAME') ?: 'TransfertPro CI',
    'url'      => getenv('APP_URL') ?: 'http://localhost',
    'env'      => getenv('APP_ENV') ?: 'local',
    'debug'    => getenv('APP_DEBUG') === 'true',
    'timezone' => 'Africa/Abidjan',
    'locale'   => 'fr',
    'currency' => 'FCFA',
];
