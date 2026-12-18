<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Appointment reminders: "log" (test mode, nothing is sent), "smsgate" (SMS from the
    // clinic's own Android phone), "twilio" (SMS) or "whatsapp".
    'reminders' => [
        'driver' => env('REMINDERS_DRIVER', 'log'),
        'infinireach' => [
            'api_key' => env('INFINIREACH_API_KEY'),
            'from' => env('INFINIREACH_FROM'),
            'channel' => env('INFINIREACH_CHANNEL', 'sms'),
        ],
        'smsgate' => [
            'url' => env('SMSGATE_URL', 'https://api.sms-gate.app/3rdparty/v1/messages'),
            'username' => env('SMSGATE_USERNAME'),
            'password' => env('SMSGATE_PASSWORD'),
        ],
        'twilio' => [
            'sid' => env('TWILIO_SID'),
            'token' => env('TWILIO_TOKEN'),
            'from' => env('TWILIO_FROM'),
            'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
        ],
        'whatsapp' => [
            'token' => env('WHATSAPP_TOKEN'),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'template' => env('WHATSAPP_TEMPLATE', 'appointment_reminder'),
            'version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        ],
    ],

    // Headless Chrome used to print treatment plans to PDF (see App\Services\PlanPdf).
    'browsershot' => [
        'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),
        'node_binary' => env('BROWSERSHOT_NODE_BINARY'),
        'npm_binary' => env('BROWSERSHOT_NPM_BINARY'),
        'no_sandbox' => (bool) env('BROWSERSHOT_NO_SANDBOX', false),
    ],

];
