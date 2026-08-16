<?php
if (!function_exists('__t')) {
    function __t($key, $replace = [], $locale = null)
    {
        $locale = $locale ?: app()->getLocale();
        $trans = __($key, $replace, $locale);
        if ($trans === $key) {
            $trans = __($key, $replace, 'id');
        }
        return $trans;
    }
}
