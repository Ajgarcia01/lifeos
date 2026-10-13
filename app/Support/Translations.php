<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Loads the JSON interface translations for a locale. English strings are
 * used as keys, so English needs no dictionary.
 */
class Translations
{
    /**
     * @return array<string, string>
     */
    public static function for(string $locale): array
    {
        if ($locale === 'en') {
            return [];
        }

        $path = lang_path("{$locale}.json");

        if (! File::exists($path)) {
            return [];
        }

        return json_decode(File::get($path), true) ?? [];
    }
}
