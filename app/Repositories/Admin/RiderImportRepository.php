<?php

namespace App\Repositories\Admin;

use App\Models\Rider;
use App\Support\ActivityLogger;
use App\Support\Baserow\RegistrationForm;
use App\Support\Phone;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Imports the club's member list (Baserow "Members" grid exported as CSV) into tbl_riders.
 *
 * Only the columns the app needs are read: name, member ID, email, phone, date of birth, status and city. The
 * registration answers (emergency contact, blood type, medical notes, passport, card) stay in Baserow and are
 * never read into this project, the same rule as "Add rider". The file is read from a temporary upload and not kept.
 *
 * A rider already here is matched by member ID, then phone, then email; only empty fields are filled, so nothing
 * an admin changed is overwritten. Running the same file twice adds nobody twice. A check run ("only check") does
 * everything in a transaction and rolls it back, so its report is exactly what an import would do.
 */
class RiderImportRepository
{
    /** Column titles in the Baserow export. Other columns are ignored. */
    public const COLUMNS = [
        'full_name' => 'Full Name',
        'member_code' => 'Member ID',
        'email' => 'Email',
        'phone' => 'Phone number',
        'birth_date' => 'Date of Birth',
        'status' => 'Status',
        'city' => 'City',
    ];

    /** The club's own address, typed for members without an email: not the rider's, so left empty. */
    public const CLUB_EMAILS = ['sudaneseamateurcyclists@gmail.com'];

    public const MAX_ROWS = 5000;

    /**
     * @return array{success: bool, message: string, saved?: bool, created?: int, updated?: int, unchanged?: int,
     *   skipped?: list<array{row: int, member: string, reason: string}>,
     *   notes?: list<array{row: int, member: string, note: string}>, abroad?: list<string>}
     */
    public function import(string $path, bool $save): array
    {
        try {
            $rows = $this->read($path);
        } catch (RuntimeException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        $report = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => [], 'notes' => [], 'abroad' => []];

        try {
            DB::beginTransaction();
            $seenPhones = [];
            $seenEmails = [];
            foreach ($rows as $line => $row) {
                $this->importRow($line, $row, $report, $seenPhones, $seenEmails);
            }
            $save ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return ['success' => false, 'message' => __('admin.riders_import.failed')];
        }

        if ($save) {
            ActivityLogger::log('riders_imported', 'Imported riders from the member list (CSV)', null, [
                'created' => $report['created'],
                'updated' => $report['updated'],
                'skipped' => count($report['skipped']),
            ]);
        }

        return [
            'success' => true,
            'saved' => $save,
            'message' => __($save ? 'admin.riders_import.done' : 'admin.riders_import.checked', [
                'created' => $report['created'],
                'updated' => $report['updated'],
                'skipped' => count($report['skipped']),
            ]),
        ] + $report;
    }

    /** @return array<int, array<string, string>> line number => our keys */
    private function read(string $path): array
    {
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            throw new RuntimeException(__('admin.riders_import.unreadable'));
        }

        try {
            $header = fgetcsv($handle, null, ',', '"', '');
            if (!$header) {
                throw new RuntimeException(__('admin.riders_import.empty'));
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]); // Excel's BOM
            $index = [];
            foreach (self::COLUMNS as $key => $title) {
                $found = array_search(mb_strtolower($title), array_map(fn($h) => mb_strtolower(trim((string) $h)), $header), true);
                if ($found === false && in_array($key, ['full_name', 'phone'], true)) {
                    throw new RuntimeException(__('admin.riders_import.missing_column', ['column' => $title]));
                }
                $index[$key] = $found === false ? null : $found;
            }

            $rows = [];
            $line = 1;
            while (($cells = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $line++;
                if ($cells === [null] || implode('', $cells) === '') {
                    continue;
                }
                if (count($rows) >= self::MAX_ROWS) {
                    throw new RuntimeException(__('admin.riders_import.too_many', ['max' => self::MAX_ROWS]));
                }
                $rows[$line] = array_map(fn($i) => $i === null ? '' : trim((string) ($cells[$i] ?? '')), $index);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function importRow(int $line, array $row, array &$report, array &$seenPhones, array &$seenEmails): void
    {
        $name = trim(preg_replace('/\s+/u', ' ', $row['full_name']));
        $code = strtoupper(preg_replace('/\s+/', '', $row['member_code'])) ?: null;
        $label = $name !== '' ? $name . ($code ? " ({$code})" : '') : ($code ?? '#' . $line);
        $skip = function (string $reason, array $params = []) use (&$report, $line, $label) {
            $report['skipped'][] = ['row' => $line, 'member' => $label, 'reason' => __('admin.riders_import.reasons.' . $reason, $params)];
        };
        $note = function (string $key, array $params = []) use (&$report, $line, $label) {
            $report['notes'][] = ['row' => $line, 'member' => $label, 'note' => __('admin.riders_import.notes.' . $key, $params)];
        };

        if ($name === '') {
            $skip('no_name');

            return;
        }

        // Excel turns long numbers into 2.49097E+12: the digits are gone.
        $typedPhone = ltrim($row['phone'], "'");
        if (stripos($typedPhone, 'E+') !== false) {
            $skip('phone_damaged');

            return;
        }
        $phone = Phone::normalizeAny($typedPhone);
        if ($phone === null) {
            $skip('phone_invalid');

            return;
        }
        if (isset($seenPhones[$phone])) {
            $skip('duplicate_phone', ['row' => $seenPhones[$phone]]);

            return;
        }
        $seenPhones[$phone] = $line;

        $rider = ($code ? Rider::withTrashed()->where('member_code', $code)->first() : null)
            ?? Rider::withTrashed()->where('phone', $phone)->first();
        $email = $this->email($row['email'], $line, $rider, $seenEmails, $note);
        $rider ??= $email ? Rider::withTrashed()->where('email', $email)->first() : null;

        if ($rider?->trashed()) {
            $skip('deleted_account');

            return;
        }
        if ($rider && $code && $rider->member_code && $rider->member_code !== $code) {
            $skip('other_member', ['code' => $rider->member_code]);

            return;
        }
        if ($rider && $rider->phone !== $phone) {
            $note('phone_differs');
        }

        $birthDate = $this->birthDate($row['birth_date'], $note);
        $city = $this->city($row['city']);
        if (!str_starts_with($phone, '0')) {
            $report['abroad'][] = $label;
        }

        if (!$rider) {
            $rider = new Rider([
                'full_name' => mb_substr($name, 0, 150),
                'phone' => $phone,
                'city' => $city,
                'birth_date' => $birthDate,
                'language' => 'ar',
                'bike_type' => 'road',
            ]);
            $rider->member_code = $code;
            $rider->email = $email;
            if (strcasecmp($row['status'], 'Active') === 0) {
                $rider->status = 'approved';
                $rider->approved_at = now();
                $rider->approved_by = Auth::guard('admin')->id();
            }
            $rider->save();
            $report['created']++;

            return;
        }

        // Already here: fill what is empty, change nothing an admin set.
        $fill = array_filter([
            'member_code' => $rider->member_code ? null : $code,
            'email' => $rider->email ? null : $email,
            'birth_date' => $rider->birth_date ? null : $birthDate,
            'city' => $rider->city ? null : $city,
        ], fn($v) => $v !== null);
        if ($fill === []) {
            $report['unchanged']++;

            return;
        }
        $rider->forceFill($fill)->save();
        $report['updated']++;
    }

    /** Lower case; empty for the club's own address and for an address another rider already has. */
    private function email(string $typed, int $line, ?Rider $rider, array &$seenEmails, callable $note): ?string
    {
        $email = mb_strtolower(trim($typed));
        if ($email === '' || in_array($email, self::CLUB_EMAILS, true)) {
            return null;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            $note('email_invalid');

            return null;
        }
        if (isset($seenEmails[$email])) {
            $note('email_shared', ['row' => $seenEmails[$email]]);

            return null;
        }
        $owner = Rider::withTrashed()->where('email', $email)->first();
        if ($owner && (!$rider || $owner->id !== $rider->id)) {
            // Matched by email later when no rider was found by member ID or phone.
            if ($rider) {
                $note('email_taken');

                return null;
            }
        }
        $seenEmails[$email] = $line;

        return $email;
    }

    /** d/m/Y as Baserow exports it; empty when it cannot be a rider's birthday. */
    private function birthDate(string $typed, callable $note): ?string
    {
        if ($typed === '') {
            return null;
        }
        if (!preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $typed, $m) || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $note('birth_date_invalid');

            return null;
        }
        $date = Carbon::create((int) $m[3], (int) $m[2], (int) $m[1]);
        if ($date->isAfter(now()->subYears(5)) || $date->isBefore(now()->subYears(100))) {
            $note('birth_date_invalid');

            return null;
        }

        return $date->toDateString();
    }

    /** "Omdurman - ام درمان" -> "Omdurman", the same names "Add rider" stores. */
    private function city(string $typed): ?string
    {
        $english = trim(explode(' - ', $typed)[0]);
        if ($english === '') {
            return null;
        }
        foreach (RegistrationForm::CITY_NAMES as $name) {
            if (strcasecmp($name, $english) === 0) {
                return $name;
            }
        }

        return mb_substr($english, 0, 100);
    }
}
