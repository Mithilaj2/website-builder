<?php
declare(strict_types=1);

/**
 * PHP 8.5 compatibility and the fixes from the first cPanel test round:
 * image uploads, website checks (no deprecated calls), rollback when the checks themselves crash,
 * retry after a rollback, the demo-text warning, visible upload errors, labels and the hidden QA password.
 *
 *   php tests/php85_compat_test.php http://127.0.0.1:8080 info@channelsoftech.com 'Password123' /path/to/builder "mysql:host=127.0.0.1;dbname=DB|USER|PASS"
 *
 * Run it on the PHP version the server uses (8.1 – 8.5). The last two arguments let the test break the
 * website checks on purpose (by renaming one of the test website's tables for a moment) and read the builder log.
 */

require __DIR__ . '/support.php';

[$_, $base, $email, $password, $root, $dsn] = $argv + [null, 'http://127.0.0.1:8080', 'info@channelsoftech.com', '', dirname(__DIR__), ''];
$base = rtrim((string) $base, '/');
$root = rtrim((string) $root, '/');
$sfx = substr(bin2hex(random_bytes(3)), 0, 6);
$pass = $fail = 0;
$tmp = sys_get_temp_dir();
[$d, $u, $p] = explode('|', (string) $dsn) + ['', '', ''];
$pdo = new PDO($d, $u, $p, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$logFile = "$root/storage/logs/app-" . date('Y-m-d') . '.log';
$logStart = is_file($logFile) ? filesize($logFile) : 0;

$a = new Client($base);
check('Login', ($a->login($email, $password)['json']['ok'] ?? false) === true);
$serverPhp = (string) ($a->req('GET', 'login', [], false)['headers']['x-powered-by'][0] ?? '');
echo 'Builder runs on ' . ($serverPhp ?: 'unknown PHP (X-Powered-By hidden)') . ', this test on PHP ' . PHP_VERSION . "\n";

echo "\n== No calls that PHP 8.5 deprecates ==\n";
$hits = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $path = $f->getPathname();
    if (!str_ends_with($path, '.php') || preg_match('#/(generated_websites|storage|tests|\.git)/#', $path)) {
        continue;
    }
    if (preg_match('/\b(curl_close|curl_share_close|imagedestroy|finfo_close|xml_parser_free|mysqli_execute)\s*\(|PDO::MYSQL_ATTR_|\$http_response_header/', $src = (string) file_get_contents($path), $m)) {
        $hits[] = substr($path, strlen($root) + 1) . ' (' . $m[0] . ')';
    }
    // fputcsv()/fgetcsv() must pass the escape argument (a notice since PHP 8.4)
    preg_match_all('/\b(?:fputcsv|fgetcsv|str_getcsv)\(.*?\);/s', $src, $calls);
    foreach ($calls[0] as $call) {
        if (!str_ends_with(preg_replace('/\s+/', '', $call), "'');")) {
            $hits[] = substr($path, strlen($root) + 1) . ' (' . strtok($call, '(') . ' without escape)';
        }
    }
}
check('Builder, website engine, templates and libraries are free of them', !$hits, implode(', ', array_slice($hits, 0, 5)));
$boot = (string) file_get_contents("$root/app/bootstrap.php");
check('A deprecation notice is logged, never turned into an error', str_contains($boot, 'E_DEPRECATED') && str_contains($boot, 'PHP deprecation:'));

echo "\n== Image uploads ==\n";
$img = makeImageFile("$tmp/php85_$sfx.png", 600, 400);
$jpg = "$tmp/php85_$sfx.jpg";
$im = imagecreatetruecolor(500, 300);
imagefill($im, 0, 0, imagecolorallocate($im, 200, 120, 40));
imagejpeg($im, $jpg, 85);
unset($im);
$gif = "$tmp/php85_$sfx.gif";
$im = imagecreatetruecolor(120, 80);
imagefill($im, 0, 0, imagecolorallocate($im, 40, 120, 200));
imagegif($im, $gif);
unset($im);
$r = $a->req('POST', 'categories', ['name' => "PHP85 test $sfx", 'description' => '', 'status' => 'inactive', 'image' => new CURLFile($img, 'image/png', 'category.png')]);
$catId = (int) ($r['json']['id'] ?? 0);
if (!$catId) {
    $catId = (int) $pdo->query('SELECT id FROM wb_categories WHERE name = ' . $pdo->quote("PHP85 test $sfx"))->fetchColumn();
}
$catImg = (string) $pdo->query("SELECT image FROM wb_categories WHERE id = $catId")->fetchColumn();
check('Category image uploads (was a 500 error on PHP 8.5)', $r['code'] === 200 && ($r['json']['ok'] ?? false) && $catImg !== '' && is_file("$root/public/$catImg"), $r['code'] . ' ' . substr($r['body'], 0, 200));
$a->req('POST', "categories/$catId/delete");

// A website made from a template whose demo SEO text names the demo business
$cat = (int) $pdo->query("SELECT id FROM wb_categories WHERE slug = 'restaurant'")->fetchColumn();
$tid = (int) $pdo->query("SELECT id FROM wb_templates WHERE code = 'restaurant_template_07'")->fetchColumn();
$a->req('GET', 'websites/create', [], false);
$r = $a->req('POST', 'websites', ['client_mode' => 'new', 'client_id' => '__new', 'new_business_name' => "Sunrise Bakery $sfx", 'new_contact_person' => 'Asha', 'new_email' => "sunrise$sfx@sunrisebakery.in", 'new_phone' => '+91 98450 11223', 'new_address' => 'MG Road, Bengaluru', 'name' => "Sunrise Bakery $sfx", 'category_id' => $cat, 'template_id' => $tid, 'domain' => '']);
preg_match('#websites/(\d+)#', (string) ($r['json']['redirect'] ?? ''), $m);
$wid = (int) ($m[1] ?? 0);
check('Test website created', $wid > 0, substr($r['body'], 0, 200));

$files = [];
foreach ([[$jpg, 'image/jpeg', 'shop.jpg'], [$img, 'image/png', 'cake.png'], [$gif, 'image/gif', 'icon.gif']] as $i => [$path, $mime, $name]) {
    $files["files[$i]"] = new CURLFile($path, $mime, $name);
}
$r = $a->req('POST', "websites/$wid/media", ['folder' => 'general'] + $files);
check('Website media: JPG, PNG and GIF upload', $r['code'] === 200 && count($r['json']['items'] ?? []) === 3, $r['code'] . ' ' . substr($r['body'], 0, 200));
$logo = $r['json']['items'][1]['path'] ?? '';

echo "\n== Demo text warning in the review checklist ==\n";
$labels = static fn () => array_column($a->req('GET', "websites/$wid/checklist")['json']['items'] ?? [], 'detail', 'label');
$cl = $labels();
check('Checklist warns that the demo business name is still in the SEO text', isset($cl['Template demo text is still in use']) && str_contains($cl['Template demo text is still in use'], 'Butter & Bloom') && str_contains($cl['Template demo text is still in use'], 'meta description'), json_encode($cl['Template demo text is still in use'] ?? array_keys($cl)));
$det = $a->req('GET', "websites/$wid/settings")['json'];
$site = $det['site'] ?? [];
$save = ['name' => "Sunrise Bakery $sfx", 'tagline' => 'Fresh every morning', 'email' => "sunrise$sfx@sunrisebakery.in", 'phone' => '+91 98450 11223', 'address' => 'MG Road, Bengaluru', 'hours' => (string) ($site['hours'] ?? ''), 'footer_about' => 'A neighbourhood bakery in Bengaluru.', 'footer_text' => 'All rights reserved.', 'seo_description' => "Sunrise Bakery $sfx, Bengaluru: fresh bread, cakes and coffee.", 'seo_keywords' => 'bakery Bengaluru', 'header_button_text' => 'Order', 'header_button_url' => 'page:contact'];
$r = $a->req('POST', "websites/$wid/settings/details", $save);
$cl = $labels();
check('Warning clears once the client\'s own text replaces it', ($r['json']['ok'] ?? false) && !isset($cl['Template demo text is still in use']), json_encode($r['json']['errors'] ?? ($cl['Template demo text is still in use'] ?? '')));

echo "\n== Website checks on this PHP version ==\n";
function generate(Client $a, int $wid, ?int $runId = null, ?string $stopAfter = null): array
{
    if ($runId === null) {
        $r = $a->req('POST', "websites/$wid/generate");
        if (!($r['json']['ok'] ?? false)) {
            return ['status' => 'not-started', 'error' => $r['json']['message'] ?? $r['body'], 'steps' => []];
        }
        $runId = (int) $r['json']['state']['run_id'];
    }
    $s = ['status' => 'error', 'steps' => []];
    for ($i = 0; $i < 30; $i++) {
        $s = $a->req('POST', "websites/$wid/generations/$runId/step")['json']['state'] ?? ['status' => 'error', 'steps' => []];
        $done = array_column($s['steps'] ?? [], 'status', 'step_key');
        if ($s['status'] !== 'running' || ($stopAfter !== null && ($done[$stopAfter] ?? '') === 'success')) {
            return $s + ['run_id' => $runId];
        }
    }
    return $s + ['run_id' => $runId];
}
$st = generate($a, $wid);
$stepLog = static fn (array $st, string $key) => (string) (array_column($st['steps'] ?? [], 'log', 'step_key')[$key] ?? '');
check('Generation succeeds, including "Run website checks"', ($st['status'] ?? '') === 'success', json_encode($st['error'] ?? '') . ' ' . $stepLog($st, 'smoke_test'));
check('The checks fetched the pages over HTTP with the QA login (not the rendering fallback)', str_contains($stepLog($st, 'smoke_test'), 'page(s)') && !str_contains($stepLog($st, 'smoke_test'), 'could not reach'), $stepLog($st, 'smoke_test'));

echo "\n== The checks themselves crash: the previous version comes back ==\n";
$w = $pdo->query("SELECT folder_path, table_prefix FROM wb_websites WHERE id = $wid")->fetch(PDO::FETCH_ASSOC);
$live = "$root/" . trim((string) $w['folder_path'], '/');
$inode = static function (string $f): int|false {
    clearstatcache(true, $f);
    return @fileinode($f);
};
$before = $inode("$live/index.php");
$st = generate($a, $wid, null, 'swap');
$swapped = $inode("$live/index.php") !== $before;
$t = $w['table_prefix'] . 'pages';
$pdo->exec("RENAME TABLE `$t` TO `{$t}_php85hold`");
try {
    $st = generate($a, $wid, (int) $st['run_id']);
} finally {
    $pdo->exec("RENAME TABLE `{$t}_php85hold` TO `$t`");
}
check('New code was published before the checks ran', $swapped);
check('Run fails at "Run website checks" with a clear reason', ($st['status'] ?? '') === 'failed' && str_contains((string) ($st['error'] ?? ''), 'The website checks could not run'), (string) ($st['error'] ?? ''));
check('Previous version put back (same files as before this run)', $inode("$live/index.php") === $before && str_contains($stepLog($st, 'smoke_test'), 'previous version of the website was restored'), $stepLog($st, 'smoke_test'));
check('Website marked Generation Failed', $pdo->query("SELECT status FROM wb_websites WHERE id = $wid")->fetchColumn() === 'failed');
$r = $a->req('POST', "websites/$wid/generations/{$st['run_id']}/retry");
$pending = array_filter($r['json']['state']['steps'] ?? [], static fn ($s) => $s['status'] === 'pending');
check('Retry rebuilds from the first step (the restored code is not re-checked as if new)', ($r['json']['ok'] ?? false) && count($pending) === count($r['json']['state']['steps'] ?? [1, 2]), json_encode(array_column($r['json']['state']['steps'] ?? [], 'status')));
$st = generate($a, $wid, (int) $st['run_id']);
check('Retry succeeds', ($st['status'] ?? '') === 'success' && $inode("$live/index.php") !== $before, json_encode([$st['status'] ?? '', $st['error'] ?? '']));

echo "\n== Upload errors are shown, labels, QA password ==\n";
$app = $a->req('GET', 'assets/js/app.js', [], false)['body'];
check('Forms show a lasting error inside the form when the server fails (incl. too-large files)', str_contains($app, 'WB.showFail') && str_contains($app, 'xhr.status === 413') && str_contains($app, 'Nothing was saved.'));
$ws = $a->req('GET', 'assets/js/pages/website-workspace.js', [], false)['body'];
check('Media library says "Upload failed" instead of "Uploaded files appear first"', str_contains($ws, "'Upload failed: '") && str_contains($ws, ".done(() => \$hint.text('Uploaded files appear first.'))"));
check('Every form label is linked to its field', str_contains($app, 'WB.linkLabels') && str_contains($app, 'htmlFor'));
$set = $a->req('GET', 'settings', [], false)['body'];
check('Review & generate hides the QA password until Show or Copy is clicked', str_contains($ws, 'data-qa-show') && str_contains($ws, 'data-qa-copy') && !str_contains($ws, "WB.esc(res.qa_password)"));
$css = $a->req('GET', 'assets/css/app.css', [], false)['body'];
check('Dashboard cards fit the smallest phones (320px)', str_contains($css, '@media (max-width: 399.98px)') && str_contains($css, '.stat-card > div:last-child { min-width: 0; }'));
check('QA password is hidden, with Show and Copy buttons', (bool) preg_match('/<input[^>]+type="password"[^>]+id="qaPassword"/', $set) && str_contains($set, 'id="qaPwToggle"') && str_contains($set, 'id="qaPwCopy"'));

echo "\n== Template preview pictures ==\n";
$folders = glob("$root/templates/*/*_template_[0-9][0-9]", GLOB_ONLYDIR) ?: [];
$withPrev = array_filter($folders, static fn ($f) => is_file("$f/preview.jpg") && (getimagesize("$f/preview.jpg")[0] ?? 0) >= 800);
check('Every bundled template folder has a preview.jpg', count($folders) === 100 && count($withPrev) === 100, count($withPrev) . ' of ' . count($folders));
$t = $pdo->query("SELECT id, category_id, preview_image FROM wb_templates WHERE code = 'services_template_03'")->fetch(PDO::FETCH_ASSOC);
if ($t) {
    $pdo->exec('UPDATE wb_templates SET preview_image = NULL WHERE id = ' . (int) $t['id']); // as if registered before the picture existed
    $list = $a->req('GET', 'websites/templates', ['category' => $t['category_id']])['json']['templates'] ?? [];
    $row = array_values(array_filter($list, static fn ($r) => (int) $r['id'] === (int) $t['id']))[0] ?? [];
    $img = (string) $pdo->query('SELECT preview_image FROM wb_templates WHERE id = ' . (int) $t['id'])->fetchColumn();
    check('A template registered without a picture gets it the next time the template list is shown', !empty($row['preview_url']) && $img !== '' && is_file("$root/public/$img"), json_encode($row));
    if ($t['preview_image'] && $t['preview_image'] !== $img) {
        @unlink("$root/public/{$t['preview_image']}");
    }
}

echo "\n== Builder log ==\n";
$log = is_file($logFile) ? (string) file_get_contents($logFile, false, null, $logStart) : '';
check('No PHP deprecation notices logged during this test', !str_contains($log, 'PHP deprecation:'), implode("\n", array_slice(preg_grep('/PHP deprecation/', explode("\n", $log)) ?: [], 0, 3)));

// Clean up the test website
$code = (string) $pdo->query("SELECT site_code FROM wb_websites WHERE id = $wid")->fetchColumn();
$a->req('POST', "websites/$wid/delete", ['confirm' => $code]);
@unlink($img);
@unlink($jpg);
@unlink($gif);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
