<?php
/*
 * Point Member Sync: sends a store's POS customers, staff and point
 * transactions to Point Member. Plain PHP 7.4+, no dependencies, made to run
 * on XAMPP with Windows Task Scheduler calling sync.php every minute.
 */

define('PMS_VERSION', '1.0.0');
define('PMS_ROOT', dirname(__DIR__));
define('PMS_DATA', PMS_ROOT . DIRECTORY_SEPARATOR . 'data');
define('PMS_TASK', 'PointMember Sync');

require __DIR__ . '/Config.php';
require __DIR__ . '/Log.php';
require __DIR__ . '/Db.php';
require __DIR__ . '/Api.php';
require __DIR__ . '/Schedule.php';
require __DIR__ . '/Syncer.php';
require __DIR__ . '/Runner.php';
require __DIR__ . '/Task.php';

// XAMPP's php.ini says Europe/Berlin; the schedule and log use the store's time.
$pmsTz = (string) Config::get('timezone', Config::preset('timezone', 'UTC'));
if (!@date_default_timezone_set($pmsTz)) {
    date_default_timezone_set('UTC');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
