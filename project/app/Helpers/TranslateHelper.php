<?php

namespace App\Helpers;

use Illuminate\Support\Facades\App;

class TranslateHelper{

    public static function translate(string $key, array $replace = [], ?string $locale = null): string{
        $locale = $locale ?? App::getLocale();
        // Use Laravel's __() helper with JSON translations
        return __($key, $replace, $locale);
    }
}





