<?php
declare(strict_types=1);

/**
 * Builder "Forgot password", and the search/sharing extras of generated websites (runtime 1.8.0):
 * robots.txt, sitemap.xml, canonical and share tags, business details, Google Analytics, Search Console,
 * the WhatsApp chat button and Force HTTPS.
 *
 *   php tests/seo_extras_test.php <builder-url> <email> <password> <website-id> <mail-dir> [site-db-dsn]
 *
 * website-id: a website generated with runtime 1.8.0 or later (regenerate it first if it is older).
 * mail-dir:   folder where a local SMTP sink writes received messages, e.g. python3 tools/mailsink.py /tmp/mailsink;
 *             the builder's config must send mail there ('mail' => ['smtp' => ['host' => '127.0.0.1', 'port' => 2525, 'encryption' => 'none']]).
 * site-db-dsn: optional "mysql:host=…;dbname=…|user|pass" of the builder database: lets the test switch Force HTTPS
 *             on directly (it can only be saved from an https page) and clear old rate-limit rows.
 */

require __DIR__ . '/support.php';

[$_, $base, $email, $password, $wid, $mailDir, $dsn] = $argv + [null, 'http://127.0.0.1:8080', 'info@channelsoftech.com', '', '0', '/tmp/mailsink', ''];
$base = rtrim((string) $base, '/');
$wid = (int) $wid;
$sfx = substr(bin2hex(random_bytes(3)), 0, 6);
$pass = $fail = 0;
$started = time();
$pdo = null;
if ($dsn !== '') {
    [$d, $du, $dp] = explode('|', $dsn) + ['', '', ''];
    $pdo = new PDO($d, $du, $dp, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("DELETE FROM wb_password_resets WHERE ip IN ('127.0.0.1', '::1')");
}

/** Decoded bodies of the emails received for $rcpt since the test started. */
function inbox(string $dir, string $rcpt, int $since, int $expect = 1, int $wait = 8): array
{
    $out = [];
    for ($i = 0; $i < $wait * 4; $i++) {
        $out = [];
        foreach (glob(rtrim($dir, '/') . '/*.eml') ?: [] as $f) {
            if (filemtime($f) < $since) {
                continue;
            }
            $raw = (string) file_get_contents($f);
            if (stripos(strtok($raw, "\r\n"), $rcpt) !== false) {
                $out[] = stripos($raw, 'quoted-printable') !== false ? quoted_printable_decode($raw) : $raw;
            }
        }
        if (count($out) >= $expect) {
            return $out;
        }
        usleep(250000);
    }
    return $out;
}

$b = new Client($base);
check('Builder login', ($b->login($email, $password)['json']['ok'] ?? false) === true);

echo "\n== Builder: forgot password ==\n";
$g = new Client($base);
$login = $g->req('GET', 'login', [], false)['body'];
check('Sign-in page links to "Forgot your password?"', str_contains($login, 'forgot-password') && str_contains($login, 'Forgot your password?'));
$page = $g->req('GET', 'forgot-password', [], false);
check('Forgot password page loads', $page['code'] === 200 && str_contains($page['body'], 'Send reset link') && str_contains($page['body'], 'name="email"'));

$user = "reset$sfx@example.com";
$oldPw = 'OldPass' . $sfx . '42';
$r = $b->req('POST', 'users', ['name' => "Reset Test $sfx", 'email' => $user, 'role' => 'viewer', 'status' => 'active', 'password' => $oldPw, 'password_confirmation' => $oldPw]);
check('Test user created', ($r['json']['ok'] ?? false) === true, $r['body']);

$unknown = $g->req('POST', 'forgot-password', ['email' => "nobody$sfx@example.com"]);
$known = $g->req('POST', 'forgot-password', ['email' => strtoupper($user)]);
check('Same reply for unknown and known addresses (no account enumeration)', ($unknown['json']['ok'] ?? false) && ($known['json']['ok'] ?? false) && $unknown['json']['message'] === $known['json']['message'], json_encode([$unknown['json'], $known['json']]));
check('Invalid email refused', isset($g->req('POST', 'forgot-password', ['email' => 'not-an-email'])['json']['errors']['email']));
$mail = inbox($mailDir, $user, $started);
preg_match('#(https?://[^\s"<]+/reset-password\?token=([a-f0-9]{64}))#', $mail[0] ?? '', $lm);
check('Reset email arrives with a one-hour link', count($mail) === 1 && isset($lm[2]) && str_contains($mail[0], 'Reset your Website Builder password') && str_contains($mail[0], '60 minutes'), substr($mail[0] ?? 'no mail', 0, 300));
check('No email for an unknown address', inbox($mailDir, "nobody$sfx@example.com", $started, 1, 1) === []);
$token = $lm[2] ?? '';
if ($pdo) {
    $stored = (string) $pdo->query('SELECT token_hash FROM wb_password_resets WHERE email = ' . $pdo->quote($user) . ' AND token_hash IS NOT NULL')->fetchColumn();
    check('Only a hash of the token is stored', $stored === hash('sha256', $token) && $stored !== $token);
}

$rp = $g->req('GET', 'reset-password?token=' . $token, [], false)['body'];
check('Reset page shows the new-password form', str_contains($rp, 'name="password_confirmation"') && str_contains($rp, 'value="' . $token . '"'));
$bad = $g->req('GET', 'reset-password?token=' . str_repeat('a', 64), [], false)['body'];
check('A wrong token shows "expired or already used"', str_contains($bad, 'expired or has already been used') && !str_contains($bad, 'name="password_confirmation"'));
$weak = $g->req('POST', 'reset-password', ['token' => $token, 'password' => 'short', 'password_confirmation' => 'short']);
check('Weak password refused', ($weak['json']['ok'] ?? true) === false && isset($weak['json']['errors']['password']));
$mismatch = $g->req('POST', 'reset-password', ['token' => $token, 'password' => 'NewPass' . $sfx . '77', 'password_confirmation' => 'Different123']);
check('Mismatched confirmation refused', ($mismatch['json']['ok'] ?? true) === false);
$newPw = 'NewPass' . $sfx . '77';
$ok = $g->req('POST', 'reset-password', ['token' => $token, 'password' => $newPw, 'password_confirmation' => $newPw]);
check('New password saved; sends you to sign in', ($ok['json']['ok'] ?? false) && str_ends_with((string) ($ok['json']['redirect'] ?? ''), '/login'), $ok['body']);
$again = $g->req('POST', 'reset-password', ['token' => $token, 'password' => 'Another' . $sfx . '88', 'password_confirmation' => 'Another' . $sfx . '88']);
check('The link works only once', ($again['json']['ok'] ?? true) === false && str_contains((string) $again['json']['message'], 'expired'));
$c1 = new Client($base);
$c2 = new Client($base);
check('Signs in with the new password; the old one no longer works', ($c1->login($user, $newPw)['json']['ok'] ?? false) === true && ($c2->login($user, $oldPw)['json']['ok'] ?? true) === false);
for ($i = 0; $i < 3; $i++) {
    $g->req('POST', 'forgot-password', ['email' => $user]);
}
$all = inbox($mailDir, $user, $started, 4, 3);
check('At most 3 reset emails per address per hour', count($all) === 3, (string) count($all));
$act = $b->req('GET', 'activity/list', ['q' => 'password.reset'])['json']['rows'] ?? [];
check('Requests and resets are in the activity log', count(array_filter($act, static fn ($a) => str_contains(json_encode($a), 'password.reset'))) >= 2);
foreach ($b->req('GET', 'users/list', ['q' => $user])['json']['rows'] ?? [] as $u) {
    if ($u['email'] === $user) {
        $b->req('POST', "users/{$u['id']}/delete");
    }
}

echo "\n== Website: robots.txt and sitemap.xml ==\n";
$set = $b->req('GET', 'settings', [], false)['body'];
preg_match('/id="qaPassword" value="([A-Za-z0-9]+)"/', $set, $m);
$qa = 'qa:' . ($m[1] ?? '');
$acc = $b->req('GET', "websites/$wid/admin-account")['json'] ?? [];
$adminUrl = rtrim((string) ($acc['url'] ?? ''), '/');
$siteUrl = substr($adminUrl, 0, -strlen('admin'));
$site = new Client(rtrim($siteUrl, '/'));
$site->basic = $qa;
$robots = $site->req('GET', 'robots.txt', [], false);
check('robots.txt is built by the website: blocks /admin, points to the sitemap', $robots['code'] === 200 && str_contains(implode('', $robots['headers']['content-type'] ?? []), 'text/plain')
    && preg_match('#Disallow: \S*/admin#', $robots['body']) === 1 && preg_match('#Sitemap: https?://\S+/sitemap\.xml#', $robots['body']) === 1, $robots['body']);
$sm = $site->req('GET', 'sitemap.xml', [], false);
$xml = @simplexml_load_string($sm['body']);
$locs = [];
if ($xml !== false) {
    foreach ($xml->url as $u) {
        $locs[] = (string) $u->loc;
    }
}
check('sitemap.xml is valid XML with absolute addresses, the homepage first', $sm['code'] === 200 && $xml !== false && $locs && $locs[0] === $siteUrl && !array_filter($locs, static fn ($l) => !preg_match('#^https?://#', $l)), substr($sm['body'], 0, 300));
$home = $site->req('GET', '', [], false)['body'];
$origin = substr($siteUrl, 0, strlen($siteUrl) - strlen((string) parse_url($siteUrl, PHP_URL_PATH)));
$sitePath = (string) parse_url($siteUrl, PHP_URL_PATH);
preg_match_all('#href="(?:' . preg_quote($origin, '#') . ')?(' . preg_quote($sitePath, '#') . '[a-z0-9-]+)"#', $home, $mm);
$menu = array_values(array_unique(array_map(static fn ($p) => $origin . $p, $mm[1])));
check('Every page linked from the homepage menu is in the sitemap', $menu && !array_diff($menu, $locs), json_encode(array_values(array_diff($menu, $locs))));
if (preg_match('#href="(?:' . preg_quote($origin, '#') . ')?(' . preg_quote($sitePath, '#') . '(?:properties|packages|tours|rooms|projects|portfolio|listings|destinations|vehicles|services|work))"#', $home, $lp)) {
    $idx = $site->req('GET', substr($lp[1], strlen($sitePath)), [], false)['body'];
    preg_match_all('#href="(?:' . preg_quote($origin, '#') . ')?(' . preg_quote($lp[1], '#') . '/[a-z0-9-]+)"#', $idx, $items);
    $want = array_map(static fn ($p) => $origin . $p, array_unique(array_merge([$lp[1]], $items[1])));
    check('The listing index and its listings are in the sitemap', count($want) > 1 && !array_diff($want, $locs), json_encode(array_values(array_diff($want, $locs))));
}

if (preg_match('#href="(?:' . preg_quote($origin, '#') . ')?(' . preg_quote($sitePath, '#') . '(?:index\.php/)?shop)"#', $home, $sp)) {
    $shopPage = $site->req('GET', substr($sp[1], strlen($sitePath)), [], false)['body'];
    preg_match_all('#href="(?:' . preg_quote($origin, '#') . ')?(' . preg_quote($sp[1], '#') . '/product/[a-z0-9-]+)"#', $shopPage, $pp);
    $want = array_map(static fn ($p) => $origin . $p, array_unique(array_merge([$sp[1]], $pp[1])));
    check('The shop and its products are in the sitemap', count($want) > 1 && !array_diff($want, $locs), json_encode(array_values(array_diff($want, $locs))));
}

echo "\n== Website: search and sharing tags ==\n";
check('Homepage: canonical address, og:url, og:site_name, og:description, twitter card',
    str_contains($home, '<link rel="canonical" href="' . $siteUrl . '">') && str_contains($home, '<meta property="og:url" content="' . $siteUrl . '">')
    && str_contains($home, 'property="og:site_name"') && str_contains($home, 'property="og:description"') && str_contains($home, 'name="twitter:card"'));
preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $home, $ld);
$data = json_decode($ld[1] ?? '', true);
check('Homepage: business details for Google (schema.org name, address or organisation, url)', is_array($data) && ($data['@context'] ?? '') === 'https://schema.org'
    && in_array($data['@type'] ?? '', ['LocalBusiness', 'Organization'], true) && ($data['name'] ?? '') !== '' && ($data['url'] ?? '') === $siteUrl, $ld[1] ?? 'none');
check('No SVG share images (social networks do not show them)', !preg_match('#og:image" content="[^"]+\.svg#', $home));
$about = $site->req('GET', 'about', [], false)['body'];
check('Inner pages get their own canonical address; business details only on the homepage', str_contains($about, '<link rel="canonical" href="' . $siteUrl . 'about">') && !str_contains($about, 'application/ld+json'));
$nf = $site->req('GET', 'no-such-page-' . $sfx, [], false);
check('404 pages have no canonical address', $nf['code'] === 404 && !str_contains($nf['body'], 'rel="canonical"'));

echo "\n== Website admin: analytics, verification, WhatsApp, Force HTTPS ==\n";
$owner = "seo$sfx@example.com";
$ownerPw = (string) ($b->req('POST', "websites/$wid/admin-account", ['email' => $owner, 'name' => 'SEO Owner'])['json']['password'] ?? '');
$adm = new Client($adminUrl);
$adm->basic = $qa;
$adm->req('GET', 'login', [], false);
check('Owner signs in to the website admin', ($adm->req('POST', 'login', ['email' => $owner, 'password' => $ownerPw])['json']['ok'] ?? false) === true);
$sp = $adm->req('GET', 'settings', [], false)['body'];
check('Settings has the "Search, analytics & WhatsApp" card', str_contains($sp, 'id="extrasCard"') && str_contains($sp, 'name="ga_id"') && str_contains($sp, 'name="force_https"'));
$e1 = $adm->req('POST', 'settings/extras', ['ga_id' => 'UA-12345-1', 'gsc_verification' => 'bad code!']);
check('Old (UA-) analytics IDs and malformed verification codes are refused', isset($e1['json']['errors']['ga_id'], $e1['json']['errors']['gsc_verification']));
$e2 = $adm->req('POST', 'settings/extras', ['force_https' => '1']);
check('Force HTTPS cannot be switched on from a plain-http page (it would lock visitors out without SSL)', isset($e2['json']['errors']['force_https']));
$cur = $adm->req('GET', 'api/settings')['json'] ?? [];
$s0 = (array) ($cur['site'] ?? []);
$details = ['name' => $s0['name'] ?? 'Site', 'tagline' => $s0['tagline'] ?? '', 'email' => $s0['email'] ?? '', 'phone' => $s0['phone'] ?? '', 'whatsapp' => '', 'address' => $s0['address'] ?? '',
    'hours' => $s0['hours'] ?? '', 'footer_about' => $s0['footer_about'] ?? '', 'footer_text' => $s0['footer_text'] ?? '', 'seo_description' => $cur['seo']['description'] ?? '', 'seo_keywords' => $cur['seo']['keywords'] ?? '',
    'header_button_text' => $s0['header_button']['text'] ?? '', 'header_button_url' => $s0['header_button']['url'] ?? ''];
foreach ((array) ($s0['social'] ?? []) as $k => $u) {
    if ($k !== 'whatsapp') {
        $details['social_' . $k] = $u;
    }
}
$adm->req('POST', 'api/settings/details', $details);
$e3 = $adm->req('POST', 'settings/extras', ['whatsapp_button' => '1']);
check('The WhatsApp button needs a WhatsApp number first', isset($e3['json']['errors']['whatsapp_button']));
$adm->req('POST', 'api/settings/details', ['whatsapp' => '+91 98450 12345'] + $details);
$meta = '<meta name="google-site-verification" content="AbCdEf_123-xyz987654" />';
$ok = $adm->req('POST', 'settings/extras', ['ga_id' => 'g-ab12cd34ef', 'gsc_verification' => $meta, 'whatsapp_button' => '1', 'whatsapp_message' => 'Hello! I have a question & more', 'whatsapp_position' => 'left']);
check('Saved: analytics ID, the whole verification tag pasted, WhatsApp button with a first message', ($ok['json']['ok'] ?? false) === true, $ok['body']);
$h = $site->req('GET', '', [], false)['body'];
check('Google Analytics 4 tag on the website', str_contains($h, 'googletagmanager.com/gtag/js?id=G-AB12CD34EF') && str_contains($h, "gtag('config','G-AB12CD34EF')"));
check('Search Console verification tag (code taken from the pasted tag)', str_contains($h, '<meta name="google-site-verification" content="AbCdEf_123-xyz987654">'));
check('WhatsApp button on the left with the number and the message', preg_match('#<a class="wb-wa-float" href="https://wa\.me/919845012345\?text=Hello%21%20I%20have%20a%20question%20%26%20more"[^>]*style="position:fixed;left:#', $h) === 1);
$pv = $b->req('GET', "websites/$wid/preview", [], false)['body'];
check('The builder preview is never tracked by Google Analytics', !str_contains($pv, 'googletagmanager'));
if ($pdo) {
    $prefix = (string) $pdo->query('SELECT table_prefix FROM wb_websites WHERE id = ' . $wid)->fetchColumn();
    $row = json_decode((string) $pdo->query("SELECT setting_value FROM {$prefix}settings WHERE setting_key = 'extras'")->fetchColumn(), true);
    $pdo->prepare("UPDATE {$prefix}settings SET setting_value = ? WHERE setting_key = 'extras'")->execute([json_encode(['force_https' => true] + $row)]);
    $hr = $site->req('GET', 'about?x=1', [], false);
    check('Force HTTPS sends plain-http visits to the same https address (301)', $hr['code'] === 301 && preg_match('#^https://[^/]+' . preg_quote((string) parse_url($siteUrl, PHP_URL_PATH), '#') . 'about\?x=1$#', $hr['location']) === 1, $hr['code'] . ' ' . $hr['location']);
    $pdo->prepare("UPDATE {$prefix}settings SET setting_value = ? WHERE setting_key = 'extras'")->execute([json_encode(['force_https' => false] + $row)]);
}
$off = $adm->req('POST', 'settings/extras', ['ga_id' => '', 'gsc_verification' => '', 'whatsapp_message' => '']);
$h2 = $site->req('GET', '', [], false)['body'];
check('Switched off again: no analytics, verification or button', ($off['json']['ok'] ?? false) && !str_contains($h2, 'googletagmanager') && !str_contains($h2, 'google-site-verification') && !str_contains($h2, 'wb-wa-float'));
$adm->req('POST', 'api/settings/details', ['whatsapp' => (string) ($s0['whatsapp'] ?? '')] + $details);

echo "\n" . ($fail ? "\033[31m" : "\033[32m") . "$pass passed, $fail failed\033[0m\n";
exit($fail ? 1 : 0);
