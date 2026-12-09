<?php
declare(strict_types=1);

/**
 * Public generated websites: a website on the builder server can be opened by everyone with the link
 * (no QA password); all others keep asking for it.
 *
 *   php tests/public_websites_test.php <builder-url> <email> <password> <public-id> <private-id> <apache-sites-url> <db-dsn>
 *
 * <apache-sites-url> is generated_websites/ served by Apache (Basic Auth needs Apache), e.g.
 * http://127.0.0.1:8081/website-builder/generated_websites
 */

require __DIR__ . '/support.php';

[$_, $base, $email, $password, $pubId, $privId, $sites, $dsn] = $argv + [null, '', '', '', 0, 0, '', ''];
$base = rtrim((string) $base, '/');
$sites = rtrim((string) $sites, '/');
[$d, $u, $p] = explode('|', (string) $dsn) + ['', '', ''];
$pdo = new PDO($d, $u, $p, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pass = $fail = 0;
$root = dirname(__DIR__);
$folder = static fn (int $id) => basename((string) $pdo->query("SELECT folder_path FROM wb_websites WHERE id = $id")->fetchColumn());
$pub = $folder((int) $pubId);
$priv = $folder((int) $privId);
$code = static function (string $url, array $opts = []): int {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_NOBODY => false, CURLOPT_TIMEOUT => 30] + $opts);
    curl_exec($ch);
    return (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
};
$robots = static function (string $url): string {
    $h = '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADERFUNCTION => static function ($c, $line) use (&$h) { if (stripos($line, 'x-robots-tag:') === 0) { $h = trim(substr($line, 13)); } return strlen($line); }]);
    curl_exec($ch);
    return $h;
};

$a = new Client($base);
check('Login', ($a->login($email, $password)['json']['ok'] ?? false) === true);
$a->req('POST', "websites/$pubId/access", ['public' => '0']);
$a->req('POST', "websites/$privId/access", ['public' => '0']);

echo "\n== Default: team only ==\n";
check('A generated website asks for the QA password', $code("$sites/$pub/") === 401);
check('Generated websites are kept out of search engines', $robots("$sites/$pub/") === 'noindex, nofollow');
$page = $a->req('GET', "websites/$pubId", ['step' => 8], false)['body'];
check('Review & generate has "Who can open the website", set to Team only', str_contains($page, 'id="accessCard"') && preg_match('/id="accessTeam" value="0"\s+checked/', $page) === 1);

echo "\n== Make one website public ==\n";
$r = $a->req('POST', "websites/$pubId/access", ['public' => '1']);
check('Saved', ($r['json']['ok'] ?? false) && ($r['json']['public'] ?? false) === true, $r['body']);
$parent = (string) file_get_contents("$root/generated_websites/.htaccess");
$htPub = (string) file_get_contents("$root/generated_websites/$pub/.htaccess");
$htPriv = (string) file_get_contents("$root/generated_websites/$priv/.htaccess");
check('Each website carries its own protection (works on Apache and LiteSpeed); the folder above only blocks listings',
    !str_contains($parent, 'AuthType') && str_contains($parent, 'Options -Indexes')
    && str_contains($htPriv, '# BEGIN Channel Softech QA') && str_contains($htPriv, 'Require valid-user')
    && str_contains($htPub, '# BEGIN Channel Softech QA') && !str_contains($htPub, 'AuthType') && str_contains($htPub, 'noindex'));
check('Saving checks the link like a visitor and reports that it opens', ($r['json']['check']['open'] ?? null) === true && ($r['json']['check']['status'] ?? 0) === 200, json_encode($r['json']['check'] ?? null));
require_once "$root/app/Modules/Generator/QaAccess.php";
$skeleton = (string) file_get_contents("$root/runtime/skeleton/.htaccess");
check('Exports leave the QA block out (an installed website never asks for the QA password)',
    \App\Modules\Generator\QaAccess::strip($htPriv) === $skeleton && \App\Modules\Generator\QaAccess::strip($htPub) === $skeleton);
$exp = (string) file_get_contents("$root/app/Modules/Exports/Exporter.php");
check('…the export uses that', str_contains($exp, "QaAccess::strip((string) file_get_contents(\$path))"));
check('The public website opens with no password, with its pages', $code("$sites/$pub/") === 200 && $code("$sites/$pub/about") === 200);
check('…but is still kept out of search engines', $robots("$sites/$pub/") === 'noindex, nofollow');
check('Other websites still ask for the password', $code("$sites/$priv/") === 401);
check('…also when reached through the public website’s address', $code("$sites/$pub/../$priv/", [CURLOPT_PATH_AS_IS => true]) === 401
    && $code("$sites/$pub/%2e%2e/$priv/", [CURLOPT_PATH_AS_IS => true]) === 401 && $code("$sites/$priv/?x=/$pub/") === 401);
check('No folder listing', in_array($code("$sites/"), [401, 403], true));
$qa = '';
if (preg_match('/id="qaPassword" value="([A-Za-z0-9]+)"/', $a->req('GET', 'settings', [], false)['body'], $m)) {
    $qa = $m[1];
}
check('The QA login still opens the others', $code("$sites/$priv/", [CURLOPT_USERPWD => "qa:$qa"]) === 200);
$hist = $a->req('GET', "websites/$pubId/generations")['json'];
check('Review page shows "Public — no password" instead of the QA login', ($hist['public'] ?? null) === true);
check('Activity log records it', (int) $pdo->query("SELECT COUNT(*) FROM wb_activity_log WHERE action = 'website.made_public' AND entity_id = " . (int) $pubId)->fetchColumn() >= 1);

echo "\n== Search engines ==\n";
$a->req('POST', "websites/$pubId/access", ['public' => '1', 'indexing' => '1']);
check('Allowing search engines removes the noindex header for that website only', $robots("$sites/$pub/") === '' && $robots("$sites/$priv/") === 'noindex, nofollow'
    && !str_contains((string) file_get_contents("$root/generated_websites/$pub/.htaccess"), '# BEGIN Channel Softech QA'));
$a->req('POST', "websites/$pubId/access", ['public' => '0', 'indexing' => '1']);
check('Search engines cannot be allowed on a team-only website', (int) $pdo->query("SELECT allow_indexing FROM wb_website_access WHERE website_id = " . (int) $pubId)->fetchColumn() === 0);

echo "\n== Back to team only, archive, restore ==\n";
check('Team only again asks for the password', $code("$sites/$pub/") === 401);
$t = $a->req('POST', "websites/$pubId/access", ['public' => '0'])['json'];
check('…and the check confirms it', ($t['check']['open'] ?? null) === false && ($t['check']['status'] ?? 0) === 401, json_encode($t['check'] ?? null));
$a->req('POST', "websites/$pubId/access", ['public' => '1']);
$a->req('POST', "websites/$pubId/status?status=archived");
check('Archiving takes a public website off', $code("$sites/$pub/") === 401 && str_contains((string) file_get_contents("$root/generated_websites/$pub/.htaccess"), 'AuthType Basic'));
$x = $a->req('POST', "websites/$pubId/access", ['public' => '1']);
check('An archived website cannot be made public', $x['code'] === 422);
$a->req('POST', "websites/$pubId/status?status=restore");
check('Restoring makes it public again', $code("$sites/$pub/") === 200);
$v = new Client($base);
check('Not signed in: cannot change access', in_array($v->req('POST', "websites/$pubId/access", ['public' => '0'])['code'], [401, 403], true));

echo "\n== Upgrade and regeneration ==\n";
// The old layout (one rule on the folder above) is replaced when a website page is opened.
file_put_contents("$root/generated_websites/.htaccess", "AuthType Basic\nAuthName \"old\"\nRequire valid-user\n");
$a->req('GET', "websites/$pubId", ['step' => 8], false);
check('After an upgrade, opening a website page moves protection into each website', !str_contains((string) file_get_contents("$root/generated_websites/.htaccess"), 'AuthType') && $code("$sites/$pub/") === 200 && $code("$sites/$priv/") === 401);
$a->req('POST', "websites/$privId/access", ['public' => '0']);
$g = $a->req('POST', "websites/$privId/generate")['json'];
$run = (int) ($g['state']['run_id'] ?? 0);
$st = [];
for ($i = 0; $run && $i < 30; $i++) {
    $st = $a->req('POST', "websites/$privId/generations/$run/step")['json']['state'] ?? [];
    if (($st['status'] ?? '') !== 'running') {
        break;
    }
}
check('Regenerating a team-only website keeps it protected (and its checks pass with the QA login)', ($st['status'] ?? '') === 'success' && $code("$sites/$priv/") === 401, json_encode($st['error'] ?? ''));

$a->req('POST', "websites/$pubId/access", ['public' => '0']);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
