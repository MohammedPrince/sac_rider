<?php

namespace App\Models\Concerns;

/**
 * Bilingual columns stored as <field>_en / <field>_ar.
 * $model->tr('title') gives the current language, falling back to English.
 */
trait HasTranslations
{
    public function tr(string $field): ?string
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

        return $this->{"{$field}_{$locale}"} ?: $this->{"{$field}_en"};
    }
}
