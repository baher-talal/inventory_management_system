<?php
return [
    'spreadsheet_id' => env('GOOGLE_SPREADSHEET_ID', ''),
    'credentials'    => env('GOOGLE_APPLICATION_CREDENTIALS', storage_path('app/google-credentials.json')),
    'sheets' => [
        'sales'      => env('GOOGLE_SHEET_SALES', 'Sales'),
        'inventory'  => env('GOOGLE_SHEET_INVENTORY', 'Inventory'),
        'attendance' => env('GOOGLE_SHEET_ATTENDANCE', 'Attendance'),
    ],
];
