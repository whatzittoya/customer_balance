<?php
/*
 * First-time (and later) setup: the POS MySQL login, which database is the
 * store's POS, php.exe for the scheduled task, time zone. Then a test call to
 * Point Member with the key that came in the zip.
 */
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/web.php';

if (Config::preset('key') === null) {
    page_head('Setup');
    echo '<div class="card"><h1>Sync app is incomplete</h1><p><code>data/preset.php</code> is missing. '
        . 'Download the sync app for this store again from Point Member (super admin → client → Download sync app) and unzip it here.</p></div>';
    page_foot();
    exit;
}

$saved = (array) Config::get('db', []);
$creds = $_SESSION['setup_db'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'connect') {
        $pass = (string) ($_POST['pass'] ?? '');
        if ($pass === '' && !empty($_POST['keep_pass']) && isset($saved['pass'])) {
            $pass = (string) $saved['pass'];
        }
        $try = [
            'host' => trim((string) ($_POST['host'] ?? '')) ?: '127.0.0.1',
            'port' => (int) ($_POST['port'] ?? 3306) ?: 3306,
            'user' => trim((string) ($_POST['user'] ?? '')),
            'pass' => $pass,
        ];
        $_SESSION['setup_form'] = ['host' => $try['host'], 'port' => $try['port'], 'user' => $try['user']];
        try {
            Db::connect($try);
            $_SESSION['setup_db'] = $try;
            flash('ok', 'Connected to MySQL. Now pick the POS database.');
        } catch (Throwable $e) {
            unset($_SESSION['setup_db']);
            flash('err', 'Could not connect: ' . $e->getMessage());
        }
        redirect('setup.php');
    }

    if ($action === 'back') {
        unset($_SESSION['setup_db']);
        redirect('setup.php');
    }

    if ($action === 'save' && is_array($creds)) {
        $name = (string) ($_POST['database'] ?? '');
        $php = trim((string) ($_POST['php_path'] ?? ''));
        $tz = trim((string) ($_POST['timezone'] ?? ''));
        try {
            $pdo = Db::connect($creds);
            if (!array_key_exists($name, Db::databases($pdo))) {
                throw new RuntimeException('Pick a database from the list.');
            }
            $missing = Db::missingTables($pdo, $name);
            if ($missing !== []) {
                throw new RuntimeException("{$name} is not a Quinos POS database: it has no " . implode(', ', $missing) . '.');
            }
            if (!in_array($tz, DateTimeZone::listIdentifiers(), true)) {
                throw new RuntimeException('Unknown time zone "' . $tz . '".');
            }
            Config::save([
                'db'         => $creds + ['name' => $name],
                'php_path'   => $php,
                'timezone'   => $tz,
                'verify_ssl' => !empty($_POST['verify_ssl']),
                'enabled'    => (bool) Config::get('enabled', false),
                'schedule'   => Schedule::get(),
            ]);
            // install-task.bat reads php.exe from here.
            Config::writeFile(PMS_DATA . '/php_path.txt', $php);
        } catch (Throwable $e) {
            flash('err', $e->getMessage());
            redirect('setup.php');
        }
        unset($_SESSION['setup_db'], $_SESSION['setup_form']);
        Log::info("Settings saved: database {$name} on {$creds['host']}:{$creds['port']}.");

        try {
            $ping = (new Api())->ping();
            flash('ok', 'Saved. Point Member answered: this is "' . ($ping['store'] ?? '?') . '". '
                . 'Next: install the scheduled task, choose how often to sync and switch it on.');
        } catch (Throwable $e) {
            flash('err', "Saved, but Point Member can't be reached yet: " . $e->getMessage());
        }
        redirect('index.php');
    }
    redirect('setup.php');
}

$form = $_SESSION['setup_form'] ?? [
    'host' => $saved['host'] ?? '127.0.0.1',
    'port' => $saved['port'] ?? 3306,
    'user' => $saved['user'] ?? 'root',
];
$dataWritable = is_writable(PMS_DATA);

page_head('Setup');
?>
<h1><?= Config::isConfigured() ? 'Settings' : 'Set up Point Member Sync' ?></h1>
<?php if (!$dataWritable): ?>
    <div class="note">The folder <code><?= e(PMS_DATA) ?></code> is not writable. Give the Users group "Modify" rights on it, or settings and logs can't be saved.</div>
<?php endif; ?>

<?php if (!is_array($creds)): ?>
<div class="card">
    <h2>1. POS database server</h2>
    <p class="hint" style="margin-top:0;">The MySQL server the Quinos POS uses on this computer. Read access is enough: the sync never changes the POS.</p>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="connect">
        <div class="row">
            <div><label>Host</label><input type="text" name="host" value="<?= e($form['host']) ?>" required></div>
            <div><label>Port</label><input type="number" name="port" value="<?= e($form['port']) ?>" min="1" max="65535" required></div>
        </div>
        <div class="row">
            <div><label>User</label><input type="text" name="user" value="<?= e($form['user']) ?>" required></div>
            <div>
                <label>Password</label>
                <input type="password" name="pass" value="" autocomplete="new-password" placeholder="<?= isset($saved['pass']) ? 'Leave blank to keep the saved password' : '' ?>">
                <?php if (isset($saved['pass'])): ?><input type="hidden" name="keep_pass" value="1"><?php endif; ?>
            </div>
        </div>
        <div class="actions"><button class="btn btn-primary">Connect</button>
            <?php if (Config::isConfigured()): ?><a class="btn" href="index.php">Cancel</a><?php endif; ?></div>
    </form>
</div>

<?php else:
    try {
        $dbs = Db::databases(Db::connect($creds));
        $error = null;
    } catch (Throwable $e) {
        $dbs = [];
        $error = $e->getMessage();
    }
    $current = (string) ($saved['name'] ?? '');
    if ($current === '') {
        foreach ($dbs as $n => $count) {
            if ($count === 3) {
                $current = $n;
                break;
            }
        }
    }
    $tz = (string) Config::get('timezone', Config::preset('timezone', 'Asia/Makassar'));
?>
<div class="card">
    <h2>2. The store's POS database</h2>
    <p class="hint" style="margin-top:0;">Connected to <code><?= e($creds['user'] . '@' . $creds['host'] . ':' . $creds['port']) ?></code>.
        Databases marked ✓ have the customer, staff and point tables.</p>
    <?php if ($error !== null): ?><div class="note"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <label>POS database</label>
        <select name="database" required>
            <option value="">— pick the POS database —</option>
            <?php foreach ($dbs as $n => $count): ?>
                <option value="<?= e($n) ?>" <?= $n === $current ? 'selected' : '' ?>><?= e(($count === 3 ? '✓ ' : '   ') . $n) ?></option>
            <?php endforeach; ?>
        </select>

        <label>php.exe used by the scheduled task</label>
        <input type="text" name="php_path" value="<?= e(Task::phpPath()) ?>" required>
        <div class="hint">Usually <code>C:\xampp\php\php.exe</code>.<?= is_file(Task::phpPath()) ? '' : ' <strong>Not found at this path.</strong>' ?></div>

        <label>Time zone</label>
        <input type="text" name="timezone" value="<?= e($tz) ?>" list="tzs" required>
        <datalist id="tzs"><?php foreach (['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'Asia/Singapore', 'UTC'] as $z): ?><option value="<?= e($z) ?>"><?php endforeach; ?></datalist>
        <div class="hint">For "daily at" and the times in the log. Bali / Makassar: Asia/Makassar, Jakarta: Asia/Jakarta.</div>

        <label class="check" style="margin-top:14px;"><input type="checkbox" name="verify_ssl" value="1" <?= Config::get('verify_ssl', true) ? 'checked' : '' ?>> Check Point Member's HTTPS certificate</label>
        <div class="hint">Leave on. Switch off only if the test fails with a certificate error on this PC.</div>

        <div class="actions">
            <button class="btn btn-primary">Save and test</button>
        </div>
    </form>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="back"><button class="btn" style="margin-top:8px;">Back to MySQL login</button></form>
</div>
<?php endif;
page_foot();
