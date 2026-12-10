# SAC — SAC Rider App admin panel

Laravel 13 admin panel for the Sudanese Amateur Cyclists Club (نادي الدراجين الهواة السودانيين).
Coaches build workouts and training plans, approve riders, organise groups and post announcements.
English and Arabic (right-to-left).

## Setup on WAMP (Windows)

Needs PHP 8.4+, Composer and MySQL/MariaDB.

1. Create the database (phpMyAdmin or MySQL console):
   `CREATE DATABASE sac_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. In `C:\wamp64\www\GitRepo\SAC`:
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Edit `.env`: `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and the first admin
   (`SAC_ADMIN_USERNAME`, `SAC_ADMIN_PASSWORD`). Leave the password empty to get a random one printed once.
4. Build the tables and starter data:
   ```
   php artisan migrate --seed
   ```
5. Open http://localhost/GitRepo/SAC/public/admin (or run `php artisan serve` and open http://127.0.0.1:8000/admin).

## What's inside

| Section | What it does |
| --- | --- |
| Dashboard | Riders approved / waiting, rides and km this week, latest rides, sign-ups to review |
| Riders | Approve, reject, suspend; training profile (weight, FTP, threshold HR); groups; rides |
| Groups | Training groups with a coach and riders |
| Workouts | Step builder with repeat blocks, live profile chart, per-rider target preview |
| Plans | Week × day calendar of workouts; assign to a rider or a group with a start date |
| Announcements | Group rides and news, for the whole club or one group, draft / published |
| Admin accounts | Super admin, coach, viewer roles (super admins only) |
| Activity log | Every sign-in and change, with old → new values (super admins only) |

Starter data: 10 workouts (20-min GPS test, endurance, tempo, sweet spot, VO2max, threshold, recovery,
group ride, openers) and the "8 weeks to more power" plan.

See `CLAUDE.md` for the code structure and conventions.
