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

    // Rider sign-in codes. "log" writes the SMS to storage/logs/sms.log (local only, never production).
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    // Push to riders' phones. "log" writes to storage/logs/push.log; "fcm" sends through Firebase Cloud Messaging
    // with a service-account JSON file kept outside git (FCM_CREDENTIALS, e.g. storage/app/private/firebase.json).
    'push' => [
        'driver' => env('PUSH_DRIVER', 'log'),
        'fcm_credentials' => env('FCM_CREDENTIALS', 'storage/app/private/firebase.json'),
        // The app's Firebase project (google-services.json). The service account must belong to the same one.
        'app_project' => env('FCM_APP_PROJECT', 'sac-rider'),
    ],

    // The club's membership registration form on Baserow. "Add rider" in the admin panel saves the rider in our
    // database and sends the registration details (emergency contact, blood type, medical notes, passport, photo)
    // to this form only: they are not kept in our database. The form slug is the public part of its share link.
    'baserow' => [
        'url' => env('BASEROW_URL', 'https://api.baserow.io'),
        'registration_form' => env('BASEROW_REGISTRATION_FORM', 'jjS8hfg8dYmDI_pKH5VYO3DDFcLBq02Xo1_JZp-6Mt0'),
        'timeout' => (int) env('BASEROW_TIMEOUT', 20),
    ],

    // Rider app sign-in: how long a token lasts before the rider must sign in again (default 1 year).
    'rider_api' => [
        'token_days' => (int) env('RIDER_TOKEN_DAYS', 365),
    ],

    // The club's Strava API application (strava.com/settings/api, callback domain "localhost").
    // ID and secret live in .env only: never in git, never sent to the app.
    'strava' => [
        'client_id' => env('STRAVA_CLIENT_ID'),
        'client_secret' => env('STRAVA_CLIENT_SECRET'),
        // The app's return address; Strava checks its domain against the callback domain.
        'redirect_uri' => env('STRAVA_REDIRECT_URI', 'sacrider://localhost/strava'),
        // Strava reads start_date_local as the rider's wall-clock time; riders are in Sudan.
        'local_timezone' => env('STRAVA_LOCAL_TIMEZONE', 'Africa/Khartoum'),
        // Waiting for Strava to process a GPX upload: seconds before each status check (~30 s in all),
        // then a queued job. Strava: mean processing under 2 s; poll no more than once a second.
        'poll_schedule' => [1, 2, 2, 3, 3, 4, 5, 5, 5],
    ],

];
