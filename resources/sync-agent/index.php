<?php
/* Dashboard: status, on/off, schedule, run now, the Windows task and the log. */
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/web.php';

if (!Config::isConfigured()) {
    redirect('setup.php');
}

// Polled by the page while a sync runs.
if (isset($_GET['poll'])) {
    $st = Runner::status();
    $dates = Log::dates();
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode([
        'running' => Runner::isRunning() || Runner::isRequested(),
        'log'     => Log::tail($dates[0] ?? date('Y-m-d')),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'enabled') {
        $on = !empty($_POST['enabled']);
        Config::save(['enabled' => $on]);
        Log::info('Automatic sync switched ' . ($on ? 'on' : 'off') . ' in the browser.');
        flash('ok', $on ? 'Automatic sync is on.' : 'Automatic sync is off.');
    }

    if ($action === 'schedule') {
        $mode = (string) ($_POST['mode'] ?? '');
        $every = (int) ($_POST['every_' . $mode] ?? 0);
        $at = (string) ($_POST['at'] ?? '');
        $limits = ['minutes' => 59, 'hours' => 23];
        if ($mode === 'daily' ? !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $at) : (!isset($limits[$mode]) || $every < 1 || $every > $limits[$mode])) {
            flash('err', 'Check the schedule: minutes 1–59, hours 1–23, or a time like 02:00.');
        } else {
            $s = Schedule::get();
            $s['mode'] = $mode;
            if ($mode === 'daily') {
                $s['at'] = $at;
            } else {
                $s['every'] = $every;
            }
            Config::save(['schedule' => $s]);
            Log::info('Schedule set: ' . Schedule::describe(Schedule::get()) . '.');
            flash('ok', 'Schedule saved: ' . Schedule::describe(Schedule::get()) . '.');
        }
    }

    if ($action === 'run' || $action === 'resync') {
        $resync = $action === 'resync';
        if (Runner::isRunning() || Runner::isRequested()) {
            flash('err', 'A sync is already running. Wait for it to finish.');
        } elseif (Runner::startInBackground($resync)) {
            redirect('index.php?watch=' . time());
        } else {
            // This PC can't start a background process: run it here and wait.
            @set_time_limit(0);
            ignore_user_abort(true);
            session_write_close();
            $result = Runner::run(true, $resync ? 'full resync' : 'run now', $resync);
            session_start();
            redirect('index.php?done=' . ($result === Runner::BUSY ? 'busy' : '1'));
        }
    }

    if ($action === 'test') {
        try {
            $ping = (new Api())->ping();
            $db = (array) Config::get('db');
            Db::connect($db, (string) $db['name']);
            flash('ok', 'POS database OK. Point Member OK: this is "' . ($ping['store'] ?? '?') . '".');
        } catch (Throwable $e) {
            flash('err', $e->getMessage());
        }
    }

    if ($action === 'task_install' || $action === 'task_remove') {
        $r = $action === 'task_install' ? Task::install() : Task::remove();
        if ($r['ok']) {
            Log::info($action === 'task_install' ? 'Windows scheduled task installed.' : 'Windows scheduled task removed.');
            flash('ok', $action === 'task_install' ? 'Scheduled task installed.' : 'Scheduled task removed.');
        } else {
            flash('err', "Windows refused (Apache isn't running as administrator). "
                . 'Right-click ' . ($action === 'task_install' ? 'install-task.bat' : 'uninstall-task.bat')
                . ' in the sync app folder and choose "Run as administrator".' . ($r['output'] !== '' ? "\n\n" . $r['output'] : ''));
        }
    }

    redirect('index.php' . (isset($_POST['log']) ? '?log=' . urlencode((string) $_POST['log']) : ''));
}

$status = Runner::status();
$running = Runner::isRunning() || Runner::isRequested();
// Back from a Run now that has finished: say how it went.
if (isset($_GET['done']) && !$running) {
    if ($_GET['done'] === 'busy') {
        flash('err', 'A sync is already running. Wait for it to finish.');
    } elseif (($status['last_result'] ?? '') === Runner::OK) {
        flash('ok', 'Done. ' . ($status['last_message'] ?? ''));
    } elseif (($status['last_result'] ?? '') === Runner::ERROR) {
        flash('err', 'Sync failed: ' . ($status['last_message'] ?? 'see the log.'));
    }
}
$enabled = (bool) Config::get('enabled', false);
$schedule = Schedule::get();
$lastAttempt = isset($status['last_attempt_at']) ? (int) $status['last_attempt_at'] : null;
$next = Schedule::nextRun($schedule, $lastAttempt, time());
$task = Task::query();
$db = (array) Config::get('db');
$dates = Log::dates();
$logDate = isset($_GET['log']) && in_array($_GET['log'], $dates, true) ? (string) $_GET['log'] : ($dates[0] ?? date('Y-m-d'));
$lines = Log::tail($logDate);

function ago(?int $ts): string
{
    if ($ts === null) {
        return 'never';
    }
    $d = time() - $ts;
    if ($d < 60) {
        return 'just now';
    }
    if ($d < 3600) {
        return floor($d / 60) . ' min ago';
    }
    if ($d < 86400) {
        return floor($d / 3600) . ' h ago';
    }

    return floor($d / 86400) . ' days ago';
}

page_head('Dashboard');
?>
<h1>Dashboard</h1>

<div class="grid">
    <div class="stat">
        <div class="k">Automatic sync</div>
        <div class="v"><?= $enabled ? '<span class="pill ok">On</span>' : '<span class="pill off">Off</span>' ?></div>
        <div class="s"><?= e(Schedule::describe($schedule)) ?></div>
    </div>
    <div class="stat">
        <div class="k">Last sync</div>
        <div class="v">
            <?php if ($running): ?><span class="pill warn" id="runningPill">Running…</span>
            <?php elseif (($status['last_result'] ?? '') === 'ok'): ?><span class="pill ok">OK</span>
            <?php elseif (($status['last_result'] ?? '') === 'error'): ?><span class="pill bad">Failed</span>
            <?php else: ?><span class="pill off">Never</span><?php endif; ?>
            <?= e(ago(isset($status['last_finished_at']) ? (int) $status['last_finished_at'] : null)) ?>
        </div>
        <div class="s"><?= isset($status['last_ok_at']) ? 'Last success ' . e(date('j M H:i', (int) $status['last_ok_at'])) : '' ?></div>
    </div>
    <div class="stat">
        <div class="k">Next sync</div>
        <div class="v"><?= !$enabled ? '—' : ($task['installed'] || !Task::isWindows() ? e($next <= time() ? 'within a minute' : date('j M H:i', $next)) : '<span class="pill bad">No task</span>') ?></div>
        <div class="s"><?= $enabled && !$task['installed'] && Task::isWindows() ? 'Install the scheduled task below.' : '' ?></div>
    </div>
    <div class="stat">
        <div class="k">POS database</div>
        <div class="v" style="font-size:15px;"><?= e($db['name'] ?? '') ?></div>
        <div class="s"><?= e(($db['user'] ?? '') . '@' . ($db['host'] ?? '') . ':' . ($db['port'] ?? '')) ?></div>
    </div>
</div>

<?php if (!empty($status['last_message'])): ?>
    <div class="<?= ($status['last_result'] ?? '') === 'error' ? 'flash err' : 'card' ?>" style="white-space:pre-wrap;"><?= e($status['last_message']) ?></div>
<?php endif; ?>

<div class="card">
    <h2>Sync</h2>
    <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="enabled">
        <input type="hidden" name="enabled" value="<?= $enabled ? '' : '1' ?>">
        <button class="btn <?= $enabled ? '' : 'btn-primary' ?>"><?= $enabled ? 'Switch off' : 'Switch on' ?></button>
    </form>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="run"><button class="btn js-run" <?= $running ? 'disabled' : '' ?>><?= $running ? 'Running…' : 'Run now' ?></button></form>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="test"><button class="btn">Test connection</button></form>
    <form method="post" class="inline" data-confirm="Send every customer, staff member and point transaction again? Nothing is duplicated; it only takes longer.">
        <?= csrf_field() ?><input type="hidden" name="action" value="resync"><button class="btn btn-danger js-run" <?= $running ? 'disabled' : '' ?>>Full resync</button>
    </form>
    <p class="hint">Only new or changed rows are sent. Point Member saves each row under its POS id, so nothing is ever duplicated. Use Full resync if Point Member's copy was reset.</p>
</div>

<div class="card">
    <h2>Schedule</h2>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="schedule">
        <div class="modes">
            <label><input type="radio" name="mode" value="minutes" <?= $schedule['mode'] === 'minutes' ? 'checked' : '' ?>> Every
                <input type="number" name="every_minutes" min="1" max="59" value="<?= $schedule['mode'] === 'minutes' ? (int) $schedule['every'] : 15 ?>"> minutes</label>
            <label><input type="radio" name="mode" value="hours" <?= $schedule['mode'] === 'hours' ? 'checked' : '' ?>> Every
                <input type="number" name="every_hours" min="1" max="23" value="<?= $schedule['mode'] === 'hours' ? (int) $schedule['every'] : 1 ?>"> hours</label>
            <label><input type="radio" name="mode" value="daily" <?= $schedule['mode'] === 'daily' ? 'checked' : '' ?>> Every day at
                <input type="time" name="at" value="<?= e($schedule['at']) ?>" style="max-width:130px;"></label>
        </div>
        <button class="btn btn-primary">Save schedule</button>
    </form>
    <p class="hint">Balances in the member app are only as fresh as the last sync. Every 5–15 minutes suits most stores.</p>
</div>

<div class="card">
    <h2>Windows scheduled task</h2>
    <?php if (!Task::isWindows()): ?>
        <p><?= e($task['details']) ?></p>
    <?php else: ?>
        <p>Task <code><?= e(PMS_TASK) ?></code>:
            <?php if ($task['alive']): ?><span class="pill ok">Running</span>
            <?php elseif ($task['visible']): ?><span class="pill warn">Installed, not starting</span>
            <?php else: ?><span class="pill bad">Not installed</span><?php endif; ?>
            <span class="muted">· last started by Windows <?= e(ago($task['last_start'])) ?></span></p>
        <?php if ($task['visible'] && !$task['alive']): ?>
            <div class="flash err">Windows has the task, but it hasn't started the sync app in the last few minutes. In Task Scheduler, check its "Last Run Result" and that the php.exe path in it exists: <code><?= e(Task::phpPath()) ?></code></div>
        <?php elseif (!$task['installed']): ?>
            <p class="hint">Just installed it? Give it a minute and reload this page.</p>
        <?php endif; ?>
        <p class="hint">It starts the sync app every minute; the settings above decide whether that minute syncs. It runs as SYSTEM, so it keeps working when nobody is signed in to Windows.</p>
        <div class="actions" style="margin-top:6px;">
            <?php if (!$task['installed']): ?>
                <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="task_install"><button class="btn btn-primary">Install task</button></form>
            <?php else: ?>
                <form method="post" class="inline" data-confirm="Remove the scheduled task? Automatic sync stops until it is installed again.">
                    <?= csrf_field() ?><input type="hidden" name="action" value="task_remove"><button class="btn btn-danger">Remove task</button></form>
            <?php endif; ?>
        </div>
        <p class="hint">If Windows refuses: right-click <code>install-task.bat</code> (or <code>uninstall-task.bat</code>) in <code><?= e(PMS_ROOT) ?></code> → Run as administrator, or run this in an administrator Command Prompt:</p>
        <pre><?= e(Task::createCommand()) ?></pre>
        <?php if ($task['details'] !== ''): ?>
            <details style="margin-top:10px;"><summary class="hint">Task details from Windows</summary><pre><?= e($task['details']) ?></pre></details>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
        <h2 style="margin:0;">Log</h2>
        <form method="get" class="inline">
            <select name="log" onchange="this.form.submit()" style="width:auto;">
                <?php foreach ($dates ?: [$logDate] as $d): ?>
                    <option value="<?= e($d) ?>" <?= $d === $logDate ? 'selected' : '' ?>><?= e($d) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($lines === []): ?>
        <p class="hint">Nothing logged on this day.</p>
    <?php else: ?>
        <pre id="log"><?php foreach ($lines as $l): ?><?= strpos($l, ' ERROR ') !== false ? '<span class="err">' . e($l) . '</span>' : e($l) ?>
<?php endforeach; ?></pre>
        <p class="hint">The last <?= count($lines) ?> lines. Logs are kept <?= Log::KEEP_DAYS ?> days in <code>data\logs</code>.</p>
        <script>var l = document.getElementById('log'); l.scrollTop = l.scrollHeight;</script>
    <?php endif; ?>
</div>
<?php if ($running): ?>
<script>
(function () {
    var log = document.getElementById('log');
    function esc(t) { return t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function poll() {
        fetch('index.php?poll=1', {cache: 'no-store'}).then(function (r) { return r.json(); }).then(function (d) {
            if (log && d.log) {
                log.innerHTML = d.log.map(function (l) {
                    return l.indexOf(' ERROR ') !== -1 ? '<span class="err">' + esc(l) + '</span>' : esc(l);
                }).join('\n');
                log.scrollTop = log.scrollHeight;
            }
            if (d.running) { setTimeout(poll, 2000); } else { location.replace('index.php?done=1'); }
        }).catch(function () { setTimeout(poll, 4000); });
    }
    setTimeout(poll, 1500);
})();
</script>
<?php endif; ?>
<?php
page_foot();
