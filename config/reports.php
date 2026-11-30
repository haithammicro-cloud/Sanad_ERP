<?php

return [
    'fonts'    => [
        'default' => 'cairo',
        'formal'  => 'amiri',
    ],

    'paper'    => [
        'format'        => 'A4',
        'margin_top'    => 38,
        'margin_bottom' => 22,
        'margin_side'   => 12, // mm
    ],

    'digits'   => 'western', // western | arabic

    'currency' => [
        'label'    => 'جنيه مصري',
        'code'     => 'EGP',
        'decimals' => 2,
    ],

    'date_format' => 'd/m/Y',

    'sync_row_limit' => 2000, // تستخدمه المهمة 06

    'signatures' => [], // مسميات وظيفية فقط، تُقرأ من الإعدادات أو قاعدة البيانات

    'verification' => [
        'enabled'  => true,
        'base_url' => env('REPORTS_VERIFY_BASE_URL', env('APP_URL', 'http://127.0.0.1:8000')),
    ],
];
