<?php
declare(strict_types=1);

/**
 * Builder operations test: registering template folders in bulk, and the Disk space clean-ups in Settings.
 *
 *   php tests/builder_ops_test.php http://127.0.0.1:8080 info@channelsoftech.com 'Password123' /path/to/builder
 *
 * Run it on a development or staging copy: the "exports" clean-up also removes real packages older than 30 days.
 * The last argument is the builder's folder on this machine: the test places a copy of a template and a few
 * old backup files there, then checks that the builder registers and cleans them (and leaves live data alone).
 */

require __DIR__ . '/support.php';

[$_, $base, $email, $password, $root] = $argv + [null, 'http://127.0.0.1:8080', 'info@channelsoftech.com', '', dirname(__DIR__)];
$base = rtrim((string) $base, '/');
$root = rtrim((string) $root, '/');
$sfx = substr(bin2hex(random_bytes(3)), 0, 6);
$pass = $fail = 0;

$a = new Client($base);
check('Login', ($a->login($email, $password)['json']['ok'] ?? false) === true);

echo "\n== Registering template folders ==\n";
$js = $a->req('GET', 'assets/js/pages/templates.js', [], false)['body'];
check('Scan window offers "Register all", with an option to activate, one request at a time', str_contains($js, 'btnRegisterAll') && str_contains($js, 'registerAllActivate') && str_contains($js, "templates/' + id + '/status") && str_contains($js, 'function next()'));

// Two template folders copied in through "FTP": both must show up in the scan and register + activate one by one.
$codes = [];
foreach (['business_template_02', 'business_template_03'] as $i => $src) {
    $code = "zz_ops_{$sfx}_$i";
    $dir = "$root/templates/business/$code";
    exec('cp -a ' . escapeshellarg("$root/templates/business/$src") . ' ' . escapeshellarg($dir));
    $m = json_decode((string) file_get_contents("$dir/manifest.json"), true);
    $m['id'] = $code;
    $m['name'] = "Ops test $sfx $i";
    $m['description'] = "Copy made by the builder operations test ($sfx $i).";
    file_put_contents("$dir/manifest.json", json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $codes[] = $code;
}
$scan = $a->req('GET', 'templates/scan')['json']['items'] ?? [];
$found = array_values(array_filter($scan, static fn ($it) => in_array($it['folder'], $codes, true)));
check('Scan lists both copied folders as valid', count($found) === 2 && !array_filter($found, static fn ($it) => !$it['report']['ok']), json_encode(array_map(static fn ($it) => [$it['folder'], $it['report']], $found)));
$ids = [];
foreach ($found as $it) {
    $r = $a->req('POST', 'templates/register', ['category' => $it['category'], 'folder' => $it['folder']]);
    $id = (int) basename((string) ($r['json']['redirect'] ?? ''));
    $s = $id ? $a->req('POST', "templates/$id/status") : ['json' => []];
    if (($r['json']['ok'] ?? false) && ($s['json']['ok'] ?? false)) {
        $ids[] = $id;
    }
}
$rows = array_filter($a->req('GET', 'templates/list', ['q' => "zz_ops_$sfx"])['json']['rows'] ?? [], static fn ($r) => $r['status'] === 'active');
check('Both registered and activated (the same two calls "Register all" makes for each folder)', count($ids) === 2 && count($rows) === 2);
$left = array_filter($a->req('GET', 'templates/scan')['json']['items'] ?? [], static fn ($it) => in_array($it['folder'], $codes, true));
check('Registered folders no longer appear in the scan', !$left);
foreach ($ids as $id) {
    $a->req('POST', "templates/$id/status");
    $a->req('POST', "templates/$id/delete");
}
foreach ($codes as $code) {
    if (is_dir("$root/templates/business/$code")) {
        exec('rm -rf ' . escapeshellarg("$root/templates/business/$code"));
    }
}

echo "\n== Disk space ==\n";
$page = $a->req('GET', 'settings', [], false)['body'];
check('Settings has a Disk space card that loads its figures separately', str_contains($page, 'id="storageCard"') && str_contains($page, 'settings/storage') && str_contains($page, 'pages/settings.js'));

// Start from a clean slate, so every code backup left afterwards belongs to a website that still exists.
$a->req('POST', 'settings/storage/clean', ['key' => 'orphans']);
// Leftovers: code backups of a website that no longer exists, an old deletion snapshot, an old temporary file.
$old = time() - 100 * 86400;
$orphan = "$root/storage/backups/sites/site_9$sfx";
@mkdir("$orphan/20260101-000000-run1/core", 0755, true);
file_put_contents("$orphan/20260101-000000-run1/core/x.php", str_repeat('x', 50_000));
@mkdir("$root/storage/backups/websites", 0755, true);
$snapOld = "$root/storage/backups/websites/site_9{$sfx}_20260101-000000_deleted.zip";
$snapNew = "$root/storage/backups/websites/site_8{$sfx}_20261201-000000_deleted.zip";
file_put_contents($snapOld, str_repeat('s', 30_000));
touch($snapOld, $old);
file_put_contents($snapNew, 'recent');
$tmpOld = "$root/storage/temporary/zz_ops_$sfx";
@mkdir($tmpOld, 0755, true);
file_put_contents("$tmpOld/part", 'x');
touch($tmpOld, $old);
$hadCache = is_dir("$root/storage/temporary/htmlpurifier");
$liveBackups = array_values(array_filter((array) glob("$root/storage/backups/sites/site_*"), static fn ($d) => !str_contains($d, "site_9$sfx")));

$u = $a->req('GET', 'settings/storage')['json'] ?? [];
$g = $u['groups'] ?? [];
check('Disk space lists code backups, snapshots, exports, template history and temporary files with sizes and a total',
    array_keys($g) === ['code', 'snapshots', 'exports', 'templates', 'temp'] && ($u['total'] ?? '') !== '' && isset($g['code']['size'], $g['exports']['size']) && $g['templates']['clean'] === null, json_encode($u));
check('It finds the leftovers: code backups of a deleted website, an old snapshot, an old temporary folder',
    ($g['code']['clean']['count'] ?? 0) >= 1 && ($g['code']['clean']['bytes'] ?? 0) >= 50_000 && ($g['snapshots']['clean']['count'] ?? 0) >= 1 && ($g['temp']['clean']['count'] ?? 0) >= 1, json_encode($g));

$bad = $a->req('POST', 'settings/storage/clean', ['key' => '../../config']);
check('An unknown clean-up is refused', ($bad['json']['ok'] ?? true) === false);
$r1 = $a->req('POST', 'settings/storage/clean', ['key' => 'orphans']);
$r2 = $a->req('POST', 'settings/storage/clean', ['key' => 'snapshots']);
$r3 = $a->req('POST', 'settings/storage/clean', ['key' => 'temp']);
$r4 = $a->req('POST', 'settings/storage/clean', ['key' => 'exports']);
check('Each clean-up runs and says what it freed', ($r1['json']['ok'] ?? false) && ($r2['json']['ok'] ?? false) && ($r3['json']['ok'] ?? false) && ($r4['json']['ok'] ?? false)
    && str_contains((string) $r1['json']['message'], 'freeing'), json_encode([$r1['json'], $r2['json'], $r3['json'], $r4['json']]));
clearstatcache();
check('Leftovers removed', !is_dir($orphan) && !is_file($snapOld) && !is_dir($tmpOld));
$liveAfter = array_filter($liveBackups, 'is_dir');
check('Recent snapshots, live websites\' code backups and the HTML cache are kept', is_file($snapNew) && count($liveAfter) === count($liveBackups) && is_dir("$root/storage/temporary/htmlpurifier") === $hadCache);
@unlink($snapNew);
$act = $a->req('GET', 'activity/list', ['q' => 'settings.storage_cleaned'])['json']['rows'] ?? null;
check('Clean-ups are recorded in the activity log', is_array($act) && count(array_filter($act, static fn ($r) => str_contains(json_encode($r), 'storage_cleaned'))) >= 1, substr(json_encode($act), 0, 300));

echo "\n" . ($fail ? "\033[31m" : "\033[32m") . "$pass passed, $fail failed\033[0m\n";
exit($fail ? 1 : 0);
