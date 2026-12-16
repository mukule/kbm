<?php

/*
 |--------------------------------------------------------------------------
 | LOCAL-ONLY DEBUGGING
 |--------------------------------------------------------------------------
 | Detailed error pages and the Debug Toolbar are shown only to requests made
 | directly on this machine (http://localhost or 127.0.0.1, no proxy).
 |
 | Anything arriving through a tunnel such as ngrok gets the plain production
 | behaviour. The toolbar stores every request's headers and session data,
 | including the ci_session cookie, and serves them to anyone who asks with
 | ?debugbar_time=..., so exposing it would let a visitor take over another
 | user's session.
 */
$kbmLocalRequest = (static function (): bool {
    if (PHP_SAPI === 'cli') {
        return true;
    }

    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $host   = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));

    $proxied = isset($_SERVER['HTTP_X_FORWARDED_FOR'])
        || isset($_SERVER['HTTP_X_FORWARDED_HOST'])
        || isset($_SERVER['HTTP_X_ORIGINAL_HOST'])
        || isset($_SERVER['HTTP_NGROK_TRACE_ID'])
        || isset($_SERVER['HTTP_FORWARDED']);

    return in_array($remote, ['127.0.0.1', '::1'], true)
        && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)
        && ! $proxied;
})();

/*
 |--------------------------------------------------------------------------
 | ERROR DISPLAY
 |--------------------------------------------------------------------------
 | Errors are always reported (and logged); CI4's detailed error report is
 | shown only to local requests.
 */
error_reporting(E_ALL);
ini_set('display_errors', $kbmLocalRequest ? '1' : '0');

/*
 |--------------------------------------------------------------------------
 | DEBUG BACKTRACES
 |--------------------------------------------------------------------------
 */
defined('SHOW_DEBUG_BACKTRACE') || define('SHOW_DEBUG_BACKTRACE', $kbmLocalRequest);

/*
 |--------------------------------------------------------------------------
 | DEBUG MODE
 |--------------------------------------------------------------------------
 | Controls Kint and the Debug Toolbar (collection and ?debugbar_time output).
 */
defined('CI_DEBUG') || define('CI_DEBUG', $kbmLocalRequest);

unset($kbmLocalRequest);
