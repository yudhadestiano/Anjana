<?php

// Defense-in-depth: matikan output debug & Debugbar jika domain web bukan localhost/dev.*
if (PHP_SAPI !== 'cli') {
    $bootHost = preg_replace('/:\d+$/', '', strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? ''))));
    $isDevBootHost = $bootHost === ''
        || $bootHost === 'localhost'
        || $bootHost === '127.0.0.1'
        || $bootHost === '[::1]'
        || str_starts_with($bootHost, 'dev.');
    if (! $isDevBootHost) {
        error_reporting(E_ALL & ~E_DEPRECATED);
        ini_set('display_errors', '0');
        if (! defined('SHOW_DEBUG_BACKTRACE')) {
            define('SHOW_DEBUG_BACKTRACE', false);
        }
        if (! defined('CI_DEBUG')) {
            define('CI_DEBUG', false);
        }

        return;
    }
}

/*
 |--------------------------------------------------------------------------
 | ERROR DISPLAY
 |--------------------------------------------------------------------------
 | In development, we want to show as many errors as possible to help
 | make sure they don't make it to production. And save us hours of
 | painful debugging.
 |
 | If you set 'display_errors' to '1', CI4's detailed error report will show.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

/*
 |--------------------------------------------------------------------------
 | DEBUG BACKTRACES
 |--------------------------------------------------------------------------
 | If true, this constant will tell the error screens to display debug
 | backtraces along with the other error information. If you would
 | prefer to not see this, set this value to false.
 */
if (! defined('SHOW_DEBUG_BACKTRACE')) {
    define('SHOW_DEBUG_BACKTRACE', true);
}

/*
 |--------------------------------------------------------------------------
 | DEBUG MODE
 |--------------------------------------------------------------------------
 | Debug mode is an experimental flag that can allow changes throughout
 | the system. This will control whether Kint is loaded, and a few other
 | items. It can always be used within your own application too.
 */
if (! defined('CI_DEBUG')) {
    define('CI_DEBUG', true);
}
