<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY'),
        'base_url' => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
        'course_price' => (float) env('XENDIT_COURSE_PRICE', 599),
        'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
    ],

    'gohighlevel' => [
        'token' => env('GOHIGHLEVEL_API_TOKEN'),
        'location_id' => env('GOHIGHLEVEL_LOCATION_ID'),
        'email_from' => env('GOHIGHLEVEL_EMAIL_FROM', env('MAIL_FROM_ADDRESS')),
        'base_url' => env('GOHIGHLEVEL_BASE_URL', 'https://services.leadconnectorhq.com'),
        'version' => env('GOHIGHLEVEL_API_VERSION', '2021-07-28'),
        'unpaid_tag' => env('GOHIGHLEVEL_UNPAID_TAG', 'Unpaid Order - Course Checkout'),
        'failed_tag' => env('GOHIGHLEVEL_FAILED_TAG', 'Checkout Failed - Course'),
        'student_tag' => env('GOHIGHLEVEL_STUDENT_TAG', 'Students'),
        'lead_tag' => env('GOHIGHLEVEL_LEAD_TAG', 'Leads'),
    ],

];
