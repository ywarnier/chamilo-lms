<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

/*
 * Neutral country pack: no country-specific legal fields or payroll rules.
 */
return [
    'label' => 'Neutral (default)',
    'country' => null,
    'currency' => 'EUR',
    'date_format' => 'Y-m-d',
    'staff_fields' => [
        'staff_number' => 'Staff number',
        'job_title' => 'Job title',
        'contract_type' => 'Contract type',
    ],
    'student_id' => [
        'label' => 'Student number',
        'pattern' => null,
    ],
    'payroll' => [
        'period' => 'monthly',
        'employer_contributions' => false,
    ],
    'reports' => [],
];
