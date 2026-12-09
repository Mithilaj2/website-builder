<?php
declare(strict_types=1);

/**
 * Template share links: a client opens a link without logging in, sees only the templates of the
 * link (all or one category), opens live demos and picks designs. Nothing else is reachable.
 *
 *   php tests/template_shares_test.php http://127.0.0.1:8080 info@channelsoftech.com 'Password123' "mysql:host=127.0.0.1;dbname=DB|USER|PASS"
 */

require __DIR__ . '/support.php';

[$_, $base, $email, $password, $dsn] = $argv + [null, 'http://127.0.0.1:8080', 'info@channelsoftech.com', '', ''];
$base = rtrim((string) $base, '/');
[$d, $u, $p] = explode('|', (string) $dsn) + ['', '', ''];
$pdo = new PDO($d, $u, $p, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pass = $fail = 0;
$hdr = static fn (array $r, string $h) => strtolower((string) ($r['headers'][strtolower($h)][0] ?? ''));

$a = new Client($base);
check('Login', ($a->login($email, $password)['json']['ok'] ?? false) === true);

echo "\n== Builder: create a link ==\n";
$travel = (int) $pdo->query("SELECT id FROM wb_categories WHERE slug = 'travel'")->fetchColumn();
$hotel = (int) $pdo->query("SELECT id FROM wb_categories WHERE slug = 'hotel'")->fetchColumn();
$page = $a->req('GET', 'template-shares', [], false);
check('Shared designs page opens', $page['code'] === 200 && str_contains($page['body'], 'Share with client'));
check('Templates page has a "Share with client" button', str_contains($a->req('GET', 'templates', [], false)['body'], 'id="btnShareDesigns"'));
$r = $a->req('POST', 'template-shares', ['title' => 'Travel website designs for Test Tours', 'category_id' => $travel, 'client_id' => '', 'expires_days' => 30, 'allow_picks' => '1']);
$url = (string) ($r['json']['url'] ?? '');
$token = basename($url);
check('Link created for one category', ($r['json']['ok'] ?? false) && preg_match('/^[A-Za-z0-9]{32}$/', $token) === 1 && ($r['json']['templates'] ?? 0) === 10, $r['body']);
$bad = $a->req('POST', 'template-shares', ['title' => '', 'category_id' => $travel, 'expires_days' => 5]);
check('Title and expiry are validated', $bad['code'] === 422);
$shareId = (int) ($r['json']['id'] ?? 0);

echo "\n== Client: no login ==\n";
$c = new Client($base);
$g = $c->req('GET', "t/$token", [], false);
$cards = substr_count($g['body'], 'class="col-sm-6 col-lg-4 share-item"');
check('Gallery opens without a login and shows the 10 Travel designs', $g['code'] === 200 && $cards === 10, (string) $cards);
check('Gallery is kept out of search engines and does not leak the link', str_contains($hdr($g, 'x-robots-tag'), 'noindex') && $hdr($g, 'referrer-policy') === 'no-referrer' && str_contains($g['body'], 'name="robots" content="noindex'));
check('Gallery shows no builder navigation or other data', !str_contains($g['body'], 'Users &amp; Roles') && !str_contains($g['body'], 'sidebar') && !str_contains($g['body'], 'Activity Log'));
$views = (int) $pdo->query("SELECT views FROM wb_template_shares WHERE id = $shareId")->fetchColumn();
check('Opening the link is counted', $views >= 1);

$inLink = (int) $pdo->query("SELECT id FROM wb_templates WHERE category_id = $travel AND status = 'active' ORDER BY code LIMIT 1")->fetchColumn();
$other = (int) $pdo->query("SELECT id FROM wb_templates WHERE category_id = $hotel ORDER BY code LIMIT 1")->fetchColumn();
$v = $c->req('GET', "t/$token/view/$inLink", [], false);
check('Live demo opens, with the "All designs / I like this one" bar', $v['code'] === 200 && str_contains($v['body'], 'id="wb-demo-bar"') && str_contains($v['body'], "t/$token?pick=$inLink"));
check('Demo links stay inside the share link', !preg_match('#href="[^"]*/templates/\d+/preview#', $v['body']) && str_contains($v['body'], "t/$token/view/$inLink?page="));
check('Demo forms send nothing', !preg_match('#<form[^>]+action="[^"]*(/api|enquir)#', $v['body']));
$inner = $c->req('GET', "t/$token/view/$inLink", ['page' => 'about'], false);
check('Inner demo pages open', $inner['code'] === 200);
preg_match('#(?:src|href)="([^"]*t/' . $token . '/asset/' . $inLink . '/[^"?]+)#', $v['body'], $m);
$asset = $m[1] ?? '';
$ar = $asset ? $c->req('GET', substr($asset, strlen($base) + 1), [], false) : ['code' => 0];
check('Demo files (images, styles) load', $ar['code'] === 200, $asset);
check('A template outside the link’s category is not shown', $c->req('GET', "t/$token/view/$other", [], false)['code'] === 404);
check('…nor its files', $c->req('GET', "t/$token/asset/$other/css/theme.css", [], false)['code'] === 404);
$pdo->exec("UPDATE wb_templates SET status = 'inactive' WHERE id = $inLink");
check('An inactive template is not shown', $c->req('GET', "t/$token/view/$inLink", [], false)['code'] === 404 && substr_count($c->req('GET', "t/$token", [], false)['body'], 'share-item"') === 9);
$pdo->exec("UPDATE wb_templates SET status = 'active' WHERE id = $inLink");
check('Files outside the template cannot be read', $c->req('GET', "t/$token/asset/$inLink/../../../../config/config.php", [], false)['code'] === 404
    && $c->req('GET', "t/$token/asset/$inLink/..%2f..%2f..%2f..%2fconfig%2fconfig.php", [], false)['code'] === 404);
check('A wrong link shows "does not exist"', ($w = $c->req('GET', 't/' . str_repeat('A', 32), [], false))['code'] === 404 && str_contains($w['body'], 'does not exist'));
check('The builder still needs a login', $c->req('GET', 'template-shares', [], false)['code'] === 302 && $c->req('GET', "templates/$inLink/preview", [], false)['code'] === 302 && $c->req('GET', "preview-assets/template/$inLink/css/theme.css", [], false)['code'] === 302);

echo "\n== Client chooses designs ==\n";
$noCsrf = $c->req('POST', "t/$token/pick", ['template_id' => $inLink, 'name' => 'Ravi', 'phone' => '+91 98450 12345'], true, false);
check('Choosing needs the page’s security token', $noCsrf['code'] === 403);
$e = $c->req('POST', "t/$token/pick", ['template_id' => $inLink, 'name' => 'Ravi', 'phone' => 'abc']);
check('Mobile number is validated', $e['code'] === 422 && isset($e['json']['errors']['phone']));
$o = $c->req('POST', "t/$token/pick", ['template_id' => $other, 'name' => 'Ravi', 'phone' => '+91 98450 12345']);
check('A design outside the link cannot be chosen', $o['code'] === 422);
$k = $c->req('POST', "t/$token/pick", ['template_id' => $inLink, 'name' => 'Ravi Kumar <b>', 'phone' => '+91 98450 12345', 'email' => 'ravi@testtours.in', 'note' => 'Like the colours; want a Kannada page']);
check('Client chooses a design', ($k['json']['ok'] ?? false) && str_contains((string) $k['json']['message'], 'Thank you'), $k['body']);
$list = $a->req('GET', 'template-shares', [], false)['body'];
check('The choice shows in the builder, with name, mobile and note (escaped)', str_contains($list, 'Ravi Kumar &lt;b&gt;') && str_contains($list, '+91 98450 12345') && str_contains($list, 'want a Kannada page'));
check('The choice is in the activity log', (int) $pdo->query("SELECT COUNT(*) FROM wb_activity_log WHERE action = 'share.picked' AND entity_id = $shareId")->fetchColumn() >= 1);
$limited = false;
for ($i = 0; $i < 25; $i++) {
    $x = $c->req('POST', "t/$token/pick", ['template_id' => $inLink, 'name' => "Flood $i", 'phone' => '+91 98450 12345']);
    if ($x['code'] === 429) {
        $limited = true;
        break;
    }
}
check('Choices are rate limited', $limited);
$pdo->exec("DELETE FROM wb_template_share_picks WHERE share_id = $shareId AND name LIKE 'Flood %'");

echo "\n== Links that are switched off or expired ==\n";
$n = $a->req('POST', 'template-shares', ['title' => 'All designs', 'category_id' => '', 'expires_days' => 0, 'allow_picks' => '0']);
$tokAll = basename((string) ($n['json']['url'] ?? ''));
$ga = $c->req('GET', "t/$tokAll", [], false);
check('A link for all categories shows every active template, with category filters', ($n['json']['templates'] ?? 0) === (int) $pdo->query("SELECT COUNT(*) FROM wb_templates t JOIN wb_categories c ON c.id = t.category_id WHERE t.status = 'active' AND c.status = 'active'")->fetchColumn() && str_contains($ga['body'], 'share-filters'));
check('With choosing turned off, there is no "I like this one"', !str_contains($ga['body'], 'data-pick=') && $c->req('POST', "t/$tokAll/pick", ['template_id' => $inLink, 'name' => 'X', 'phone' => '+91 98450 12345'])['code'] === 422);
$a->req('POST', "template-shares/$shareId/revoke");
$gr = $c->req('GET', "t/$token", [], false);
check('A switched-off link shows "expired" and nothing else', $gr['code'] === 410 && str_contains($gr['body'], 'has expired') && !str_contains($gr['body'], 'share-item'));
check('…its demos and choosing stop too', $c->req('GET', "t/$token/view/$inLink", [], false)['code'] === 410 && $c->req('POST', "t/$token/pick", ['template_id' => $inLink, 'name' => 'X', 'phone' => '+91 98450 12345'])['code'] === 422);
$pdo->exec("UPDATE wb_template_shares SET expires_at = '2020-01-01 00:00:00' WHERE token = " . $pdo->quote($tokAll));
check('An expired link stops working', $c->req('GET', "t/$tokAll", [], false)['code'] === 410);

$pdo->exec("DELETE FROM wb_template_share_picks WHERE share_id IN (SELECT id FROM wb_template_shares WHERE token IN (" . $pdo->quote($token) . ',' . $pdo->quote($tokAll) . '))');
$pdo->exec('DELETE FROM wb_template_shares WHERE token IN (' . $pdo->quote($token) . ',' . $pdo->quote($tokAll) . ')');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
