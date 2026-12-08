<?php
/* Helpers for the browser pages: session, CSRF token, flash messages, layout. */

if (PHP_SAPI === 'cli') {
    exit("Open this page in a browser.\n");
}
session_name('pms');
session_start();

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Stops another website from pressing our buttons through this PC's browser. */
function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['_token'] ?? ''))) {
        http_response_code(419);
        exit('This form expired. Go back and reload the page.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}

function page_head(string $title, bool $refresh = false): void
{
    $store = (string) Config::preset('store', '');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . ($refresh ? '<meta http-equiv="refresh" content="5">' : '')
        . '<title>' . e($title) . ' · Point Member Sync</title><style>' . page_css() . '</style></head><body>'
        . '<header><div class="bar"><a class="brand" href="index.php">Point Member <span>Sync</span></a>'
        . ($store !== '' ? '<span class="store">' . e($store) . '</span>' : '')
        . '<nav><a href="index.php">Dashboard</a><a href="setup.php">Settings</a></nav></div></header><main>';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="flash ' . ($f[0] === 'err' ? 'err' : '') . '">' . nl2br(e($f[1])) . '</div>';
    }
    unset($_SESSION['flash']);
}

function page_foot(): void
{
    echo '</main><footer>Point Member Sync ' . e(PMS_VERSION) . ' · ' . e(Config::preset('api_url', '')) . '</footer>'
        . '<script>document.querySelectorAll("form[data-confirm]").forEach(function(f){f.addEventListener("submit",function(ev){if(!confirm(f.getAttribute("data-confirm"))){ev.preventDefault();}});});'
        . 'document.querySelectorAll("form").forEach(function(f){f.addEventListener("submit",function(){setTimeout(function(){f.querySelectorAll("button").forEach(function(b){b.disabled=true;});},0);});});</script>'
        . '</body></html>';
}

function page_css(): string
{
    return <<<'CSS'
:root{--ink:#1e1b3a;--muted:#6b6880;--line:#e4e2ee;--bg:#f6f5fb;--card:#fff;--accent:#5b21b6;--ok:#e8f7ee;--ok-ink:#166534;--bad:#fdecec;--bad-ink:#991b1b;--warn:#fff7e0;--warn-ink:#8a5a00;}
*{box-sizing:border-box;}
body{margin:0;font:14px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:var(--bg);}
header{background:#fff;border-bottom:1px solid var(--line);}
.bar{max-width:980px;margin:0 auto;padding:12px 18px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;}
.brand{font-weight:800;font-size:16px;color:var(--ink);text-decoration:none;}
.brand span{color:var(--accent);}
.store{background:#efeafc;color:var(--accent);border-radius:999px;padding:2px 10px;font-weight:700;font-size:12px;}
nav{margin-left:auto;display:flex;gap:4px;}
nav a{padding:6px 12px;border-radius:8px;color:var(--ink);text-decoration:none;font-weight:600;}
nav a:hover{background:var(--bg);}
main{max-width:980px;margin:20px auto;padding:0 18px;}
footer{max-width:980px;margin:0 auto 30px;padding:0 18px;color:var(--muted);font-size:12px;}
h1{font-size:22px;margin:0 0 14px;}
h2{font-size:16px;margin:0 0 12px;}
.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:18px;margin-bottom:16px;}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:16px;}
.stat{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;}
.stat .k{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;font-weight:700;}
.stat .v{font-size:17px;font-weight:700;margin-top:4px;}
.stat .s{font-size:12px;color:var(--muted);margin-top:2px;}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;border:1px solid var(--line);background:#fff;color:var(--ink);cursor:pointer;font:inherit;font-weight:600;text-decoration:none;}
.btn-primary{background:var(--accent);border-color:var(--accent);color:#fff;}
.btn-danger{color:var(--bad-ink);border-color:#f3c4c4;}
.btn[disabled]{opacity:.55;cursor:wait;}
.actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:14px;}
form.inline{display:inline;}
label{display:block;font-weight:600;margin:12px 0 4px;}
label.check{display:flex;align-items:center;gap:8px;font-weight:500;}
input[type=text],input[type=number],input[type=password],input[type=time],select{font:inherit;padding:8px 10px;border:1px solid var(--line);border-radius:8px;width:100%;max-width:420px;background:#fff;}
input[type=number]{max-width:110px;}
.row{display:flex;gap:14px;flex-wrap:wrap;}
.row>div{flex:1;min-width:160px;}
.hint{color:var(--muted);font-size:12px;margin-top:4px;}
.flash{background:var(--ok);color:var(--ok-ink);border-radius:8px;padding:10px 14px;margin-bottom:14px;}
.flash.err{background:var(--bad);color:var(--bad-ink);}
.note{background:var(--warn);color:var(--warn-ink);border-radius:8px;padding:10px 14px;margin:10px 0;}
.pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:700;}
.pill.ok{background:var(--ok);color:var(--ok-ink);} .pill.bad{background:var(--bad);color:var(--bad-ink);}
.pill.off{background:#eeedf4;color:var(--muted);} .pill.warn{background:var(--warn);color:var(--warn-ink);}
pre,code{font-family:ui-monospace,Consolas,Menlo,monospace;font-size:12px;}
pre{background:#14121f;color:#e8e6f3;border-radius:8px;padding:12px;overflow:auto;max-height:460px;white-space:pre-wrap;word-break:break-all;margin:0;}
pre .err{color:#fca5a5;}
code{background:#f0eef7;padding:1px 5px;border-radius:4px;word-break:break-all;}
table{border-collapse:collapse;width:100%;}
td,th{text-align:left;padding:6px 8px;border-bottom:1px solid var(--line);vertical-align:top;}
.modes label{display:flex;align-items:center;gap:8px;font-weight:500;margin:8px 0;}
.modes input[type=radio]{margin:0;}
CSS;
}
