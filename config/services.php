<?php
return [
    'twilio' => [
        'sid'            => env('TWILIO_SID'),
        'auth_token'     => env('TWILIO_AUTH_TOKEN'),
        'whatsapp_from'  => env('TWILIO_WHATSAPP_FROM', 'whatsapp:+14155238886'),
    ],
    'whatsapp' => [
        'admin_phone' => env('WHATSAPP_ADMIN_PHONE', ''),
    ],
];
