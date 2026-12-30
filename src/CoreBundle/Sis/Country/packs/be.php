<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

/*
 * Belgium example pack. Illustrative values only: overrides the neutral pack.
 */
return [
    'label' => 'Belgium (example)',
    'country' => 'BE',
    'currency' => 'EUR',
    'date_format' => 'd/m/Y',
    'staff_fields' => [
        'national_register_number' => 'National register number',
        'joint_committee' => 'Joint committee (commission paritaire)',
        'dimona_status' => 'Dimona declaration',
    ],
    'student_id' => [
        'label' => 'National register number',
        'pattern' => '^[0-9]{2}\.[0-9]{2}\.[0-9]{2}-[0-9]{3}\.[0-9]{2}$',
    ],
    'payroll' => [
        'period' => 'monthly',
        'employer_contributions' => true,
        'social_security_office' => 'ONSS/RSZ',
    ],
    'reports' => [
        'headcount' => 'Pupil headcount',
        'attendance' => 'Attendance summary',
        'dmfa' => 'DmfA quarterly declaration',
        'fiche_281_10' => 'Tax form 281.10',
    ],
];
