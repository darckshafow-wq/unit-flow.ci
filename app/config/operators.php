<?php
/**
 * Référentiel des opérateurs télécoms (Côte d'Ivoire) et de leurs préfixes.
 *
 * Les préfixes peuvent évoluer (plan de numérotation ARTCI) : mettez simplement
 * ce tableau à jour pour ajuster la validation côté serveur et côté client.
 */
return [
    'MTN' => [
        'label' => 'MTN',
        'full_name' => 'MTN Côte d’Ivoire',
        'short' => 'MTN',
        'class' => 'mtn',
        'prefixes' => [
            '05', '04', '06',
            '44', '45', '46',
            '54', '55', '56',
            '64', '65', '66',
            '74', '75', '76',
            '84', '85', '86',
            '94', '95', '96',
        ],
    ],
    'Orange' => [
        'label' => 'Orange',
        'full_name' => 'Orange Côte d’Ivoire',
        'short' => 'OM',
        'class' => 'orange',
        'prefixes' => [
            '07', '08', '09',
            '47', '48', '49',
            '57', '58', '59',
            '67', '68', '69',
            '77', '78', '79',
            '87', '88', '89',
            '97', '98', '99',
        ],
    ],
    'Moov' => [
        'label' => 'Moov',
        'full_name' => 'Moov Africa CI',
        'short' => 'MOOV',
        'class' => 'moov',
        'prefixes' => [
            '01', '02', '03',
            '40', '41', '42', '43',
            '50', '51', '52', '53',
            '60', '61', '62', '63',
            '70', '71', '72', '73',
            '80', '81', '82', '83',
            '90', '91', '92', '93',
        ],
    ],
];
