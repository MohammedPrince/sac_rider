<?php

// Rider API (mobile app). The app shows 403 messages as they are: write them for riders.
// Keep the key set the same as lang/ar/api.php.
return [
    'errors' => [
        'validation' => 'Please check the highlighted fields.',
        'unauthenticated' => 'Please sign in again.',
        'forbidden' => 'You are not allowed to do this.',
        'not_found' => 'This is not available.',
        'too_many_requests' => 'Too many tries. Please wait a moment and try again.',
        'too_large' => 'The upload is too large.',
        'server_error' => 'Something went wrong on our side. Please try again later.',
        'bad_request' => 'The request could not be processed.',

        'not_registered' => 'This number is not registered with the club yet. Fill in the join form and the club will contact you.',
        'account_rejected' => 'Your membership request was not accepted. Please contact the club for details.',
        'account_suspended' => 'Your account is suspended. Please contact the club.',
        'app_disabled' => 'The app is paused by the club for a while. Please try again later.',
        'app_disabled_rider' => 'The club has paused the app for your account. Please contact the club.',
        'not_approved' => 'Your account is waiting for the club to approve it. You can browse plans until then.',
        'invalid_credentials' => 'The phone number or password is not right. First time here? Tap "First time? Set up your password".',
        'invalid_setup_code' => 'The phone number or setup code is not right, or the code has expired. Ask the club for a new code.',
        'invalid_setup_phone' => 'The phone number and email do not match the club\'s records, or this account already has a password. Forgot it? Ask the club to reset your password.',
        'signed_in_elsewhere' => 'This account is signed in on another phone. Sign out on that phone first, or ask the club to reset your password if you changed or lost it.',
        'wrong_password' => 'Your current password is not right.',
        'incorrect_code' => 'The code is incorrect.',
        'expired' => 'The code has expired. Request a new one.',
        'assigned_by_coach' => 'Your coach gave you this plan. Ask your coach to change it.',
        'duplicate_ride' => 'This ride was already uploaded.',
        'points_invalid' => 'The route data is not valid (point :index).',

        'strava_state' => 'The Strava sign-in expired or was already used. Please connect again.',
        'strava_scope' => 'Please allow SAC Rider to upload activities to Strava.',
        'strava_not_connected' => 'Your Strava account is not connected.',
        'strava_rejected' => 'Strava did not accept this ride.',
        'strava_unavailable' => 'Strava is not available right now. Please try again later.',
    ],

    // Text on the rider's Strava activity, in the rider's language.
    'strava' => [
        'ride_name' => 'Ride',
        'recorded_with' => 'Recorded with SAC Rider',
        'power_estimated' => 'Power estimated from GPS speed',
    ],

    // The app's update prompt (GET /app/status "update") when the club wrote no message of its own.
    'update' => [
        'force' => 'A new version of SAC Rider is required. Please update the app to continue.',
        'optional' => 'A new version of SAC Rider is available. Update now for the latest features and fixes.',
    ],

    'sms' => [
        'code' => 'SAC Rider: your sign-in code is :code. It is valid for :minutes minutes. Do not share it.',
    ],
];
