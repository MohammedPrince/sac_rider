<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Key / value settings of the rider app. Read and written through App\Support\AppSwitch. */
class AppSetting extends Model
{
    protected $table = 'tbl_app_settings';

    protected $fillable = ['key', 'value'];
}
