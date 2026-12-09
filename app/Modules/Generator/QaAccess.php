<?php
declare(strict_types=1);

namespace App\Modules\Generator;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;

/**
 * QA access to generated websites on the builder server.
 * Generated sites are real, standalone sites; on the builder server they are protected with
 * HTTP Basic Auth (generated_websites/.htaccess + storage/qa/.htpasswd) so only the team can open them.
 * A website can be made public (Review & generate → Who can open it): it is then listed in that
 * .htaccess and opens without the password. Generated websites are kept out of search engines
 * unless a public website is allowed to be listed.
 */
final class QaAccess
{
    public const USER = 'qa';

    public static function baseUrl(): string
    {
        $v = rtrim((string) Settings::get('qa_sites_url', ''), '/');
        return $v !== '' ? $v : rtrim(url('generated_websites'), '/');
    }

    public static function siteUrl(array $website): string
    {
        return self::baseUrl() . '/' . basename((string) $website['folder_path']) . '/';
    }

    public static function password(): string
    {
        $plain = Crypto::decrypt((string) Settings::get('qa_password', ''));
        if ($plain === null || $plain === '') {
            $plain = self::regenerate();
        }
        return $plain;
    }

    public static function regenerate(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $plain = '';
        for ($i = 0; $i < 18; $i++) {
            $plain .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        Settings::set('qa_password', Crypto::encrypt($plain));
        self::writeFiles($plain);
        return $plain;
    }

    /** Marks the builder-managed block at the top of each generated website's .htaccess. */
    private const BEGIN = '# BEGIN Channel Softech QA';
    private const END = '# END Channel Softech QA';
    /** Version of the protection layout written to generated_websites/.htaccess. */
    private const LAYOUT = '# qa-layout: 2';

    /**
     * (Re)write the .htpasswd, generated_websites/.htaccess (no folder listing) and the QA block in
     * every generated website's own .htaccess. Each website carries its own protection, so a public
     * website simply has none: this works on Apache and on LiteSpeed, which does not support
     * "Require expr" exceptions in a parent folder.
     */
    public static function writeFiles(?string $plain = null): void
    {
        $plain ??= self::password();
        $dir = STORAGE_PATH . '/qa';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . '/.htpasswd', self::USER . ':' . password_hash($plain, PASSWORD_BCRYPT) . "\n", LOCK_EX);
        @chmod($dir . '/.htpasswd', 0644);
        $ht = "# Written by the builder. QA copies of generated websites: each website's own .htaccess\n"
            . "# asks for the QA password unless the website was made public (Review & generate).\n"
            . self::LAYOUT . "\n"
            . "Options -Indexes\n";
        if (@file_put_contents(SITES_PATH . '/.htaccess', $ht, LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write generated_websites/.htaccess. Check that the folder is writable.');
        }
        $public = self::publicSites();
        foreach (glob(SITES_PATH . '/site_*', GLOB_ONLYDIR) ?: [] as $site) {
            if (is_file("$site/.htaccess")) {
                self::protect($site, $public[basename($site)] ?? null);
            }
        }
    }

    /** Rewrite the files once after an upgrade from the old layout (one parent-folder rule). */
    public static function ensureCurrent(): void
    {
        $f = SITES_PATH . '/.htaccess';
        if (!is_file($f) || !str_contains((string) file_get_contents($f), self::LAYOUT)) {
            try {
                self::writeFiles();
            } catch (\Throwable $e) {
                \App\Core\Logger::error('QA files not updated: ' . $e->getMessage());
            }
        }
    }

    /**
     * Put the right block at the top of one website's .htaccess.
     * $public: null = team only (password); false = public, kept out of search engines; true = public and listed.
     */
    public static function protect(string $siteDir, ?bool $public): void
    {
        $file = "$siteDir/.htaccess";
        $body = self::strip((string) @file_get_contents($file));
        $block = '';
        if ($public === null) {
            $htpasswd = realpath(STORAGE_PATH . '/qa/.htpasswd') ?: STORAGE_PATH . '/qa/.htpasswd';
            $block = self::BEGIN . " (managed by the builder: QA copy, team only; never part of an export)\n"
                . "AuthType Basic\n"
                . "AuthName \"Channel Softech QA\"\n"
                . 'AuthUserFile "' . str_replace('"', '', $htpasswd) . "\"\n"
                // Payment gateway webhooks must reach QA websites without the password; they carry their own signatures.
                . "<RequireAny>\n"
                // THE_REQUEST (the original request line), because the front controller rewrites the URI to index.php.
                . "    Require expr \"%{THE_REQUEST} =~ m#^POST /[^ ?]*/pay/webhook/[a-z]+(\\\\?[^ ]*)? HTTP/#\"\n"
                . "    Require valid-user\n"
                . "</RequireAny>\n"
                . self::noindex()
                . self::END . "\n";
        } elseif ($public === false) {
            $block = self::BEGIN . " (managed by the builder: public QA copy, kept out of search engines; never part of an export)\n"
                . self::noindex()
                . self::END . "\n";
        }
        $new = $block . $body;
        if ($new !== (string) @file_get_contents($file)) {
            file_put_contents($file, $new, LOCK_EX);
        }
    }

    /** A website's .htaccess without the builder's QA block (for exports and update packages). */
    public static function strip(string $htaccess): string
    {
        return (string) preg_replace('/^' . preg_quote(self::BEGIN, '/') . '.*?^' . preg_quote(self::END, '/') . '\R?/ms', '', $htaccess);
    }

    /**
     * Open the website's link without the password, the way a client would.
     * @return array{status:int, open:bool|null} open = null when the check could not run
     */
    public static function check(array $website): array
    {
        $url = self::siteUrl($website);
        if (!function_exists('curl_init')) {
            return ['status' => 0, 'open' => null];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'ChannelSoftech-Builder-AccessCheck']);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        unset($ch);
        return ['status' => $status, 'open' => $status === 0 ? null : $status !== 401];
    }

    private static function noindex(): string
    {
        return "<IfModule mod_headers.c>\n    Header always set X-Robots-Tag \"noindex, nofollow\"\n</IfModule>\n";
    }

    /** Is this website open to everyone on the builder server? Returns ['public' => bool, 'indexing' => bool]. */
    public static function access(int $websiteId): array
    {
        try {
            $a = Database::fetch('SELECT is_public, allow_indexing FROM wb_website_access WHERE website_id = ?', [$websiteId]);
        } catch (\Throwable) {
            $a = null;
        }
        return ['public' => (bool) ($a['is_public'] ?? false), 'indexing' => (bool) ($a['is_public'] ?? false) && (bool) ($a['allow_indexing'] ?? false)];
    }

    /** Folders of public websites (not archived) => whether search engines may list them. */
    public static function publicSites(): array
    {
        try {
            $rows = Database::fetchAll(
                "SELECT w.folder_path, a.allow_indexing FROM wb_website_access a JOIN wb_websites w ON w.id = a.website_id
                 WHERE a.is_public = 1 AND w.status <> 'archived' ORDER BY w.id"
            );
        } catch (\Throwable) {
            return []; // before the migration has run
        }
        $out = [];
        foreach ($rows as $r) {
            $out[basename((string) $r['folder_path'])] = (bool) $r['allow_indexing'];
        }
        return $out;
    }
}
