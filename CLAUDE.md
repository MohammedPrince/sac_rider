# SAC — SAC Rider App backend

Admin panel (and, next, the mobile API) for the **Sudanese Amateur Cyclists Club**
(نادي الدراجين الهواة السودانيين). The Flutter rider app comes later and talks to this project.

Read the product plan first: *SAC Rider App — Product & Build Plan* (Claude Doc) and the
screen mockups (Claude Design canvas). This file covers how the code is built.

## Stack

- Laravel 13, PHP 8.4, MySQL / MariaDB (WAMP on Windows: `C:\wamp64\www\GitRepo\SAC`).
- Blade + plain CSS/JS in `public/assets/admin` (no Vite build needed for the admin panel).
  Never put a folder at `public/admin`: it shadows the `/admin` route (404 on `php artisan serve` and Apache).
- English and Arabic (RTL) everywhere: `lang/en/admin.php`, `lang/ar/admin.php`.
- Same structure as `sunXfinder` (sibling project). Follow it.

## Structure (same as sunXfinder)

```
Controller (app/Http/Controllers/Admin)  -> validates the request, picks the view/redirect
  Service   (app/Services/Admin)         -> thin layer, one method per action
    Repository (app/Repositories/Admin)  -> queries and business rules, DB transactions
```

- Repositories that change data return `['success' => bool, 'message' => string, ...]`;
  controllers turn that into a redirect with `$this->redirectWith($result, 'route.name', [...])`.
- Wrap writes in `try { ... } catch (Throwable $e) { report($e); return ['success' => false, ...]; }`.
- One controller / service / repository per admin section (riders, groups, workouts, plans,
  announcements, admin users). Do not grow one giant repository.
- Tables use the `tbl_` prefix; models set `protected $table`. Soft deletes on main tables.
- Models that matter use `LogsActivity` (writes `tbl_activity_logs` with old -> new values).
  Extra events: `ActivityLogger::log($action, $description, $model, $props)`.
- Bilingual columns are `<field>_en` / `<field>_ar`; read them with `$model->tr('title')`.
- Admin auth: guard `admin` (`tbl_admins`), middleware `admin.auth`.
  Roles: `super_admin` (everything), `coach` (training + riders), `viewer` (read only).
  Write routes sit behind `admin.role:super_admin,coach`; admin accounts and logs behind `admin.role:super_admin`.
  In views hide write buttons with `auth('admin')->user()->canEdit()`.

## Language and RTL rules

- Every visible string goes through `__('admin.…')`. Add the key to **both** `lang/en/admin.php`
  and `lang/ar/admin.php` (the key sets must match).
- `?lang=en|ar` switches language (cookie `locale`, `SetLocale` middleware). Layout sets `dir="rtl"` for Arabic.
- CSS uses logical properties (`margin-inline-start`, `text-align: start`) so one stylesheet serves both directions.
- Phone numbers, usernames, emails, numbers with units: `dir="ltr"`.

## Training model

- `App\Support\Training`: workout types, step kinds, zone table (% FTP, % threshold HR, RPE).
- Workout steps are JSON in `tbl_workouts.steps`:
  `[{kind, duration (s), low, high, cue_en, cue_ar}, {kind: "repeat", times, steps: [...]}]`.
  `low`/`high` = % of the rider's threshold. One level of repeat.
  Always pass builder input through `WorkoutSteps::normalize()`; `total_seconds` comes from `WorkoutSteps::totalSeconds()`.
- The app converts a target per rider: power meter -> watts from FTP, HR strap -> % threshold HR,
  phone only -> RPE + GPS-estimated watts. Keep the zone table the same in Laravel and Flutter.
- Plans: `tbl_plan_items` (week, day 1 = Monday ... 7 = Sunday, workout_id);
  assigned to a rider or a group through `tbl_plan_assignments`.
- The club creates rider accounts in the admin panel (non-members fill in the club's join form); riders sign in
  to the app with phone number + password (the app has no SMS-code sign-in any more). `pending` riders may sign in and browse; only `approved` riders start plans
  and upload rides; `rejected` / `suspended` cannot sign in.
- `tbl_rides` is filled by the rider API. `power_source` = `gps_estimate | power_meter | trainer`
  (`gps_estimate` power is estimated: label it so wherever the admin panel shows it).

- "Add rider" (`RiderRepository::createRider`): the rider goes into `tbl_riders`; the registration answers
  (skill, emergency contact, blood type, medical notes, address, passport, photo) go to the club's Baserow form
  through `App\Support\Baserow\RegistrationForm` only and are never stored here. One transaction: if Baserow
  refuses, the rider is rolled back. Field and option ids are constants there; update them if the form changes.
  With an email, a setup code is made at once.

## Rider API (`routes/api.php`, prefix `/api/v1`)

- The contract is `SAC_App/docs/RIDER_API.md` in the Flutter project: the app is written against its paths and
  JSON shapes. Do not rename a field or path without telling the app team.
- Same layering, under `Api`: `Controllers/Api/V1` (extend `ApiController`) -> `Services/Api` -> `Repositories/Api`.
  JSON shapes live in `app/Http/Resources/Api`.
- Every 2xx is `{"data": ...}` (`$this->data(null)` when empty, never a bare 204). Errors are
  `{"message", "reason", "errors"}`, built by `App\Exceptions\ApiExceptionRenderer`; throw
  `ApiException::make($status, 'reason')` for expected failures. Messages come from `lang/{en,ar}/api.php`
  (`Accept-Language`, `SetApiLocale`); 403 messages are shown to riders as they are.
- Sign-in: `POST /rider/login` (phone + password; email + password for older apps; 422 `invalid_credentials` for
  any wrong pair, so the API never says who is a member). `/rider/otp/…` stays for older apps only. First sign-in /
  password reset: the app sends phone + email on file (no password set yet) or phone + a 6-digit setup code from the
  rider page's "App sign-in" panel (hashed in `tbl_riders.setup_code_*`, 7 days, 5 wrong tries, shown once; needed
  for riders without an email) to `rider/setup/check`, then `rider/setup/password`. Setup fields are in `LogsActivity`'s secret list.
  Delete revokes tokens and push devices; suspend blocks through `rider.active`. Tokens last
  `services.rider_api.token_days` (365); `sanctum:prune-expired` runs daily (needs `php artisan schedule:work`).
- Auth: Sanctum bearer tokens on `Rider` (`HasApiTokens`). Middleware `rider.active` (blocks rejected/suspended)
  and `rider.approved` (403 `not_approved`). Optional-token routes use `optionalRider()`.
- Phones are stored and shown in the local form, `0` + 9 digits (`App\Support\Phone::PATTERN`, `^0[19]\d{8}$`,
  e.g. 0912345678). Inputs go through `Phone::normalizeInput()` first (accepts +249…, 00249…, spaces); the `Rider`
  model normalizes on save. SMS providers that need +249 use `Phone::international()`. Admins set a rider's app
  password on the rider page ("App sign-in" panel, `admin.riders.password`). Never log phone numbers, sign-in codes, tokens or GPS points.
  Ride points are gzipped JSON on the private disk: `storage/app/private/rides/{rider}/{ride}.json.gz`.
- SMS: `App\Support\Sms\SmsSender`, picked by `SMS_DRIVER`. `log` (local only) writes codes to `storage/logs/sms.log`.
- Strava (RIDER_API.md 4.8): the server does OAuth, keeps the tokens (`tbl_strava_links`, `encrypted` casts) and
  uploads rides; the app never sees the club secret or the tokens. All Strava HTTP goes through
  `App\Support\Strava\StravaClient` (no `->throw()`: its exception message would carry the token response body).
  Rules live in `Repositories/Api/StravaRepository`; outdoor rides go up as GPX (`GpxBuilder`, same file as the
  app's `gpx_export.dart`), indoor rides as a manual activity. Slow uploads finish in the `FinishStravaUpload`
  job, so a queue worker must run (`php artisan queue:work`). `STRAVA_CLIENT_ID` / `STRAVA_CLIENT_SECRET` in `.env` only.

- App on/off (`App\Support\AppSwitch`, RIDER_API.md 4.11): `tbl_app_settings` holds the switch for every rider
  (admin "App on / off", super_admin; `EnsureAppEnabled` on the api group answers 503 `app_disabled`, except
  `GET /app/status`); `tbl_riders.app_enabled` turns it off for one rider (403 `app_disabled_rider`, checked by
  `AppSwitch::ensureRiderAllowed` at every sign-in and in `rider.active`). Riders stay signed in.

- App & downloads (admin, super_admin, `AppReleaseRepository`, `App\Support\AppReleases`, RIDER_API.md 4.12):
  uploaded APKs in `tbl_app_releases` (files in `storage/app/private/apks`, served at `/download/android`), the
  landing page's show/hide switch for download links, and the update rule per platform (minimum version, force,
  link, message; same idea as sunXfinder's `tbl_app_versions`). Settings live in `tbl_app_settings`, cached
  (`app_releases`). `GET /app/status` carries them as `update`; the app compares its own version.
  PHP's `upload_max_filesize` / `post_max_size` must be above the APK size (the page shows the limit).

- Import riders (admin "Import riders", super_admin, `RiderImportRepository`, also `php artisan sac:import-riders file.csv
  [--check]`): the Baserow "Members" grid exported as CSV. Reads only name, member ID (`tbl_riders.member_code`),
  email, phone, date of birth, status and city; medical, emergency and passport columns stay in Baserow. Matches by
  member ID, then phone, then email and fills empty fields only; "Only check" runs in a rolled-back transaction. The
  club's own email (`CLUB_EMAILS`) is left empty. The CSV holds medical data: never commit it or keep it on the server.
- Phones abroad: `Phone::ANY_PATTERN` / `normalizeAny()` keep a non-Sudanese number as +digits (admin forms, import).
  SMS codes and the first sign-in by phone stay Sudan-only (`Phone::PATTERN`).
- Rider self-service (RIDER_API.md 4.1): `POST /rider/password` (change; signs out other phones) and
  `DELETE /rider/account` (soft delete, tokens + devices removed, Strava disconnected).
- Public pages (`Site\PageController`): `/privacy`, `/terms`, `/guide`; text in `lang/{en,ar}/legal.php`, date in
  `PageController::UPDATED`, contact `SITE_CONTACT_EMAIL`. The guide PDFs (`public/assets/site/docs/sac-rider-guide-{en,ar}.pdf`)
  are printed from `/guide?lang=..` with Chrome headless (`--print-to-pdf`); print them again when the guide text changes.

- Server tools (admin "Server tools", super_admin, `ServerToolsRepository`): health, database backups
  (`App\Support\Server\DatabaseBackup`, plain-PHP gzipped SQL in `storage/app/private/backups`, `sac:backup` nightly
  02:30, keeps 14), a fixed list of artisan commands (`ServerToolsRepository::COMMANDS`; never run typed commands),
  queued / failed jobs, and log files (`LogReader`, reads the end only; `sms.log` is hidden). The scheduler writes a
  heartbeat every minute so the page shows whether the cron job runs.

- Leaderboard (`Repositories/Api/LeaderboardRepository`, RIDER_API.md 4.10): this week as counted in Sudan (Saturday 00:00
  Africa/Khartoum; plans and reports keep Monday weeks),
  outdoor rides of approved riders, top 10 by distance and by average speed (min 20 km). Names only.

## Reports and notifications

- Reports (`ReportRepository`): read-only, every role. Weeks always start on Monday: pass
  `CarbonInterface::MONDAY` to `startOfWeek()` (Arabic locale starts on Saturday otherwise).
  GPS-estimated power is flagged and never drives an FTP suggestion.
- Notifications (`Admin\NotificationRepository`): inbox rows in `tbl_rider_notifications`, push via the
  `SendNotificationPush` job (needs `queue:work`). `PushSender` is picked by `PUSH_DRIVER` (`log` | `fcm`).
  FCM uses HTTP v1 with the service-account key at `FCM_CREDENTIALS` (not google-services.json, which is the app's).
  Device tokens (`tbl_rider_devices`) are encrypted; never log them. "Chosen riders" lists only riders with an
  active device. Rider API: RIDER_API.md 4.9.

## Commands

```
composer install
copy .env.example .env      (then set DB_* and SAC_ADMIN_*)
php artisan key:generate
php artisan migrate --seed  (super admin + starter workouts + "8 weeks to more power")
php artisan db:seed --class=DemoSeeder   (local test data: 13 riders, 2 groups; never in production)
php artisan serve           (or open http://localhost/GitRepo/SAC/public)
php artisan test
```

## Next phase (not built yet)

- A real SMS provider (`SmsSender` implementation) before production.
- Rides in the admin panel; `GET /rider/rides` (paged, for a second phone); Baserow join-form webhook.
- Password reset by OTP for admins (copy sunXfinder's `HandlesPasswordReset`).
- intervals.icu upload.
