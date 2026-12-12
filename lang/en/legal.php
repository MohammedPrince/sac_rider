<?php

// Privacy policy, terms of use and the rider manual (sac-app.com/privacy, /terms, /guide and the PDFs).
// Keep the key set the same as lang/ar/legal.php. :email is the club's contact address (config site.contact_email).
// Each section: h (heading), p (paragraphs), steps (numbered list), li (bullet list), note (one line after them); all optional.
return [
    'updated' => 'Last updated: :date',
    'contents' => 'Contents',
    'back_home' => 'Back to SAC Rider',
    'download_pdf' => 'Download PDF',
    'print' => 'Print',
    'privacy_link' => 'Privacy policy',
    'terms_link' => 'Terms of use',
    'guide_link' => 'Rider guide',

    'privacy' => [
        'title' => 'Privacy policy',
        'meta' => 'What the SAC Rider app collects, why, who sees it and how to delete your account.',
        'intro' => 'SAC Rider is the training app of the Sudanese Amateur Cyclists Club (“the club”). This policy explains what the app and the sac-app.com website collect, why, who can see it, and how to delete your account. The club does not sell your data and the app shows no ads.',
        'sections' => [
            [
                'h' => 'Who is responsible',
                'p' => ['The Sudanese Amateur Cyclists Club runs SAC Rider and decides how your data is used. Questions or requests: :email.'],
            ],
            [
                'h' => 'What we collect',
                'li' => [
                    'Your account: name, phone number, email, city, date of birth, gender (if given) and member ID. The club enters these from your membership form.',
                    'Your training profile: weight, bike type, FTP, threshold and maximum heart rate. You enter them in the app; they are used to set your workout targets.',
                    'Your rides: when you record a ride, its GPS route, time, distance, speed and elevation, and heart rate, cadence and power from your sensors, if you use any. Rides are saved on your phone first and sent to the club server when you are signed in and your account is approved.',
                    'Your phone: a scrambled code made from the phone’s identifier (so an account is used on one phone at a time), the notification token (stored encrypted), the app version and language.',
                    'Signing in: when you signed in. Passwords and setup codes are stored only in a scrambled (hashed) form that cannot be read back.',
                    'The website: a daily visit counter. It keeps a scrambled code per visitor and day, not your IP address.',
                ],
            ],
            [
                'h' => 'Your membership form',
                'p' => ['Your emergency contact, blood type, medical notes, address, passport details and photo are collected by the club’s join form, which runs on Baserow, and kept in the club’s member register. They are not stored in the app or on the app’s server. The club uses them to keep members safe on group rides and to manage membership.'],
            ],
            [
                'h' => 'Location',
                'p' => ['The app uses your location only while you record a ride. A notification on your phone shows while it records. When the ride is finished or paused by you, the app stops using GPS. Riding indoors on a trainer needs no location.'],
            ],
            [
                'h' => 'How we use your data',
                'li' => [
                    'To show your training plan, your workouts and the effort to aim for.',
                    'So your coach can follow your training and the club can make reports.',
                    'For the weekly leaderboard of the club’s members.',
                    'To send you club messages and notifications.',
                    'To manage membership and keep the service safe and working.',
                ],
            ],
            [
                'h' => 'Who can see it',
                'li' => [
                    'The club’s admins and coaches see your profile, your rides and the reports made from them.',
                    'Other members see your name with your weekly distance and average speed on the leaderboard (outdoor rides only).',
                    'People you share a ride with, when you press Share.',
                    'Services that help run the app, only for that job: Google Firebase (notifications), Baserow (the membership form) and the server host.',
                    'Strava, only if you connect it: your rides are sent there as you choose. Strava’s own privacy policy then applies to them.',
                ],
            ],
            [
                'h' => 'How it is kept safe',
                'p' => ['Everything between the app and the server is encrypted (HTTPS). Passwords are hashed; notification and Strava tokens are encrypted. A sign-in lasts at most one year. The server keeps database backups for 14 days.'],
            ],
            [
                'h' => 'Deleting your account',
                'p' => [
                    'In the app open Profile, then Delete account. Your account is closed at once: you are signed out on every phone, notifications stop, Strava is disconnected and your name leaves the leaderboard.',
                    'The club keeps your membership record and your ride history in its records, out of the app. To have them erased completely, write to :email and the club will erase them, apart from what it must keep by law. Copies in backups are gone after 14 days. Rides saved on your phone stay there until you remove the app.',
                ],
            ],
            [
                'h' => 'Children',
                'p' => ['Riders under 18 join the club with the consent of a parent or guardian, who may ask the club to see, correct or delete the child’s data.'],
            ],
            [
                'h' => 'Your choices',
                'li' => [
                    'Change your training profile in the app at any time. To correct your name, phone or email, ask the club.',
                    'Turn notifications or location off in your phone’s settings (rides cannot be recorded outdoors without location).',
                    'Disconnect Strava in Profile.',
                    'Ask the club for a copy of your data, or to correct or delete it: :email.',
                ],
            ],
            [
                'h' => 'Changes to this policy',
                'p' => ['When this policy changes, the date at the top changes. Big changes are also announced in the app.'],
            ],
        ],
    ],

    'terms' => [
        'title' => 'Terms of use',
        'meta' => 'The rules for using the SAC Rider app of the Sudanese Amateur Cyclists Club.',
        'intro' => 'These terms are the rules for using SAC Rider, the training app of the Sudanese Amateur Cyclists Club (“the club”). By using the app you accept them. Please read them together with the privacy policy.',
        'sections' => [
            [
                'h' => 'Accounts and membership',
                'li' => [
                    'Accounts are made by the club for its members. People who are not members yet fill in the club’s join form.',
                    'A new account may wait for the club’s approval. Until then you can browse plans; only approved riders start plans and upload rides.',
                    'Keep your password to yourself. An account is for one person and is used on one phone at a time.',
                    'Lost or changed phone? Ask the club to reset your password.',
                ],
            ],
            [
                'h' => 'Health and safety',
                'li' => [
                    'Cycling is hard physical exercise. Check with a doctor before you start training, especially if you have a health condition.',
                    'Stop at once if you feel pain, dizziness or shortness of breath.',
                    'Follow the traffic rules, wear a helmet, use lights at night and ride where it is safe.',
                    'Set the app up before you ride. Do not look at or touch your phone while riding in traffic.',
                    'You ride at your own risk. The app guides your training; it does not replace your own judgement or a coach’s advice.',
                ],
            ],
            [
                'h' => 'Training numbers',
                'p' => ['Workout targets, zones, power worked out from GPS, distance and speed are estimates. They depend on your phone, your sensors and the profile you entered. They are not medical advice.'],
            ],
            [
                'h' => 'Fair use',
                'li' => [
                    'Upload only rides you rode yourself. Do not fake rides or GPS positions, and do not ride in a car to climb the leaderboard.',
                    'Do not try to get into other riders’ accounts, overload the server or copy the app’s data.',
                    'The club may remove rides that break these rules.',
                ],
            ],
            [
                'h' => 'Plans and content',
                'p' => ['Training plans, workouts and messages are made by the club and its coaches for members. You may use them for your own training. Your rides stay yours; you allow the club to keep and use them for your training, the club’s reports and the leaderboard.'],
            ],
            [
                'h' => 'Other services',
                'p' => ['Strava, Google and other services you use with the app have their own terms. The club is not responsible for them.'],
            ],
            [
                'h' => 'Pausing and ending',
                'p' => ['The club may pause the app for a while, or suspend an account that breaks these terms or the club’s rules. You may delete your account at any time in Profile, Delete account.'],
            ],
            [
                'h' => 'The app as it is',
                'p' => ['The club offers the app free to its members as it is and tries to keep it working, but cannot promise it will always be available or free of mistakes. As far as the law allows, the club is not responsible for losses that come from using the app.'],
            ],
            [
                'h' => 'Changes and law',
                'p' => [
                    'When these terms change, the date at the top changes. Using the app after a change means you accept the new terms.',
                    'These terms follow the laws of the Republic of Sudan. Questions: :email.',
                ],
            ],
        ],
    ],

    'guide' => [
        'title' => 'SAC Rider: the rider guide',
        'meta' => 'How to install SAC Rider, sign in for the first time, follow a plan, record rides and use sensors and Strava.',
        'intro' => 'SAC Rider is the training app of the Sudanese Amateur Cyclists Club. Follow a plan from the club’s coaches, record your rides with just your phone, and see how you compare with other members. This guide takes you through it step by step.',
        'sections' => [
            [
                'h' => '1. Install the app',
                'steps' => [
                    'On your Android phone open sac-app.com and press “Download for Android (APK)”.',
                    'Open the downloaded file. If the phone asks, allow your browser to install apps, then press Install.',
                    'When the club releases a new version, the app tells you and opens the download for you.',
                ],
                'note' => 'iPhone: the app is not in the App Store yet.',
            ],
            [
                'h' => '2. Sign in for the first time',
                'p' => ['The club makes your account with the phone number (and email) from your membership form.'],
                'steps' => [
                    'On the sign-in screen press “First time? Set up your password”.',
                    'Enter the phone number you gave the club (0912345678) and your email. No email? Ask the club for a 6-digit setup code and type it instead.',
                    'Choose a password of at least 8 characters and type it twice. You are signed in.',
                ],
            ],
            [
                'h' => '3. Signing in later',
                'li' => [
                    'Sign in with your phone number and password. You stay signed in for a year.',
                    'Living abroad? Type your number with the country code, like +966….',
                    'An account works on one phone at a time. Changing phone? Sign out on the old one first, or ask the club to reset your password.',
                    'Without an account you can still browse plans: press “Browse plans without signing in”.',
                ],
            ],
            [
                'h' => '4. Your account status',
                'p' => ['A new account may show “Pending” until a club admin approves it. You can browse plans while you wait. Approved riders can start plans and upload rides.'],
            ],
            [
                'h' => '5. Set up your profile',
                'p' => ['Open Profile and enter your weight, bike type and, if you know them, your FTP, threshold heart rate and maximum heart rate, then press Save profile. Workout targets and estimated power are worked out from them. You do not know your FTP? Leave it empty; your coach can help you test it.'],
            ],
            [
                'h' => '6. Choose a plan',
                'steps' => [
                    'Open Plans and choose a plan to see it week by week.',
                    'Press “Start this plan”. Today’s workout then shows on the Today tab.',
                    'Your coach may also give you a plan; it shows by itself.',
                ],
            ],
            [
                'h' => '7. Workout targets',
                'p' => ['Every interval has a target zone. With a power meter or smart trainer the app shows watts, with a heart-rate strap beats per minute, and with only your phone an effort level (how hard it feels) and an estimated power. Estimated power is marked as estimated.'],
            ],
            [
                'h' => '8. Record a ride',
                'steps' => [
                    'Allow location when the app asks.',
                    'Press Record at the bottom of the screen. No workout today? Choose Free ride.',
                    'Wait until it shows “GPS good”, then press “Start ride”. The app guides each interval.',
                    'Below 3 km/h the ride pauses by itself. Use Pause and Finish at the bottom.',
                    'Press Finish and save the ride. It works without internet and uploads when you are back online.',
                ],
                'note' => 'While it records, a notification shows on your phone. Keep the phone charged and mounted on the handlebar or in a pocket.',
            ],
            [
                'h' => '9. Sensors (optional)',
                'p' => ['In Profile, Sensors, add a Bluetooth heart-rate strap, speed or cadence sensor, power meter or smart trainer. Wake the sensor first (spin the wheel or wear the strap). Saved sensors connect by themselves when you record.'],
            ],
            [
                'h' => '10. History and sharing',
                'p' => ['History shows every ride with its map, numbers and time in each zone. Press Share to send a picture or text of the ride to WhatsApp, Facebook or any app.'],
            ],
            [
                'h' => '11. Strava',
                'p' => ['In Profile press “Connect with Strava” and allow “Upload your activities”. Turn on “Upload rides automatically”, or upload rides one by one from History. Disconnect at any time; rides already on Strava stay there.'],
            ],
            [
                'h' => '12. Leaderboard',
                'p' => ['The leaderboard shows this week’s top 10 riders by distance and by average speed. It counts outdoor rides since Saturday and starts again every Saturday. Average speed counts riders with 20 km or more that week.'],
            ],
            [
                'h' => '13. Notifications',
                'p' => ['Group rides, plan news and messages from your coach arrive as notifications and stay in the bell inbox. Allow notifications when the app asks.'],
            ],
            [
                'h' => '14. Password',
                'li' => [
                    'Change it in Profile, Change password: your current password, then the new one twice.',
                    'Forgot it? Ask the club to reset it, then on the sign-in screen press “Forgot password?” and set a new one with your phone number and your email (or the code the club sends you).',
                ],
            ],
            [
                'h' => '15. Delete your account',
                'p' => ['Profile, Delete account, then confirm with your password. You are signed out everywhere and can no longer sign in. See the privacy policy for what the club keeps.'],
            ],
            [
                'h' => '16. Problems',
                'li' => [
                    '“Signed in on another phone”: sign out on the other phone, or ask the club to reset your password.',
                    '“The app is paused”: the club has paused the app for a while. Try again later.',
                    '“Update required”: press Update and install the new version.',
                    'GPS weak: go outside, away from tall buildings, and wait a moment.',
                    'Anything else: write to :email.',
                ],
            ],
        ],
    ],
];
