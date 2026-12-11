<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Phone numbers move from +249912345678 to the local form 0912345678 (riders and pending sign-in codes).
 * withTrashed rows too: the unique index covers deleted riders.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rewrite('+249%', fn(string $p) => '0' . substr($p, 4));
    }

    public function down(): void
    {
        $this->rewrite('0%', fn(string $p) => '+249' . substr($p, 1));
    }

    /** Row by row in PHP: works on MySQL and on the SQLite test database alike. */
    private function rewrite(string $like, Closure $convert): void
    {
        foreach (['tbl_riders', 'tbl_otp_codes'] as $table) {
            // eachById, not each: rows stop matching once changed, so offset pages would skip some.
            DB::table($table)->where('phone', 'like', $like)
                ->eachById(fn($row) => DB::table($table)->where('id', $row->id)->update(['phone' => $convert($row->phone)]));
        }
    }
};
