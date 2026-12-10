<?php

// The public website (landing page for the SAC Rider app).
return [
    // The club's join form (Baserow): non-members ask to join here; the club creates the account.
    'join_form_url' => env('SITE_JOIN_FORM_URL', 'https://baserow.io/form/jjS8hfg8dYmDI_pKH5VYO3DDFcLBq02Xo1_JZp-6Mt0'),

    // Store pages once the app is published. Empty: the page shows "Coming soon".
    'android_url' => env('SITE_ANDROID_URL'),
    'ios_url' => env('SITE_IOS_URL'),

    'facebook_url' => env('SITE_FACEBOOK_URL', 'https://www.facebook.com/sudanese.amateure.cyclist/'),

    'club_url' => env('SITE_CLUB_URL', 'https://sudaneseamateurcyclists.com'),
];
