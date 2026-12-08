<?php
/*
 * Started every minute by the Windows scheduled task "PointMember Sync":
 *     php.exe sync.php           sync if switched on and due
 *     php.exe sync.php --force   sync now, whatever the schedule
 *     --resync                   send every row again (with --force)
 *     --browser                  started by Run now in the browser
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/lib/bootstrap.php';
$force = in_array('--force', $argv, true);
if (!$force) {
    Task::heartbeat(); // lets the browser see that the scheduled task runs
}

if (!Config::isConfigured()) {
    fwrite(STDERR, "Not set up yet: open http://localhost/" . basename(__DIR__) . "/ in a browser first.\n");
    exit(1);
}
$resync = $force && in_array('--resync', $argv, true);
$trigger = !$force ? 'schedule' : (in_array('--browser', $argv, true) ? ($resync ? 'full resync' : 'run now') : 'command line');
$result = Runner::run($force, $trigger, $resync);
if ($force && $result === Runner::BUSY) {
    fwrite(STDERR, "A sync is already running.\n");
}
exit($result === Runner::ERROR ? 1 : 0);
