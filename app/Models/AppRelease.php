<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An uploaded APK (admin: App & downloads). The file sits in storage/app/private/apks. */
class AppRelease extends Model
{
    use LogsActivity, HasTranslations;

    protected $table = 'tbl_app_releases';

    protected $fillable = ['platform', 'version', 'file_name', 'size', 'sha256', 'notes_en', 'notes_ar', 'created_by'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'downloads' => 'integer'];
    }

    public static function directory(): string
    {
        return storage_path('app/private/apks');
    }

    public function path(): string
    {
        return self::directory() . DIRECTORY_SEPARATOR . $this->file_name;
    }

    /** The name the phone saves it as. */
    public function downloadName(): string
    {
        return "sac-rider-{$this->version}.apk";
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
