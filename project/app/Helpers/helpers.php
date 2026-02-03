<?php

use App\Helpers\TranslateHelper;

if (!function_exists('translate')) {

    function translate(string $key, array $replace = [], ?string $locale = null): string
    {
        return TranslateHelper::translate($key, $replace, $locale);
    }
}




