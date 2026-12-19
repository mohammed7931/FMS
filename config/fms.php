<?php
return [
    'baseline' => '1.9',
    // A short test password is allowed only in local/testing environments.
    'password_min_length' => in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? 6 : 15,
    'business_timezone' => env('FMS_BUSINESS_TIMEZONE', 'Asia/Gaza'),
    'roles' => ['admin' => 'مدير النظام', 'fuel_officer' => 'موظف الوقود', 'management' => 'الإدارة'],
    'fuels' => ['diesel' => 'سولار', 'petrol' => 'بنزين'],
    'defaults' => [
        'organization' => ['org_name_ar' => 'المؤسسة', 'org_name_en' => '', 'logo_path' => null, 'address' => '', 'phone' => '', 'email' => ''],
        'stock' => ['min_diesel_cl' => 20000, 'min_petrol_cl' => 10000],
        'report' => ['show_logo' => true, 'show_employee' => true, 'show_date' => true, 'show_signature' => true, 'report_footer' => ''],
        'security' => ['session_timeout_minutes' => 30],
    ],
];
