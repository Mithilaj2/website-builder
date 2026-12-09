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

    /** (Re)write the .htpasswd and the Basic Auth .htaccess for generated_websites/. */
    public static function writeFiles(?string $plain = null): void
    {
        $plain ??= self::password();
        $dir = STORAGE_PATH . '/qa';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . '/.htpasswd', self::USER . ':' . password_hash($plain, PASSWORD_BCRYPT) . "\n", LOCK_EX);
        @chmod($dir . '/.htpasswd', 0644);
        $htpasswd = realpath($dir . '/.htpasswd') ?: $dir . '/.htpasswd';
        $ht = "# Written by the builder (Settings). QA copies of generated websites: team access only.\n"
            . "Options -Indexes\n"
            . "AuthType Basic\n"
            . "AuthName \"Channel Softech QA\"\n"
            . 'AuthUserFile "' . str_replace('"', '', $htpasswd) . "\"\n"
            // Payment gateway webhooks must reach QA websites without the password; they carry their own signatures.
            . "<RequireAny>\n"
            // THE_REQUEST (the original request line), because the website's front controller rewrites the URI to index.php.
            . "    Require expr \"%{THE_REQUEST} =~ m#^POST /[^ ?]*/pay/webhook/[a-z]+(\\\\?[^ ]*)? HTTP/#\"\n"
            . self::publicRules()
            . "    Require valid-user\n"
            . "</RequireAny>\n"
            . self::robotsRules();
        file_put_contents(SITES_PATH . '/.htaccess', $ht, LOCK_EX);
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

    /** Folders of public websites (not archived), with whether search engines may list them. */
    private static function publicSites(): array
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
            $folder = basename((string) $r['folder_path']);
            if (preg_match('/^site_[0-9]+_[a-z0-9-]+$/', $folder)) { // only names that are safe in a pattern
                $out[$folder] = (bool) $r['allow_indexing'];
            }
        }
        return $out;
    }

    /** One line per public website: the request maps to a file inside its folder (after Apache resolved the path). */
    private static function publicRules(): string
    {
        $out = '';
        foreach (array_keys(self::publicSites()) as $folder) {
            $out .= "    Require expr \"%{REQUEST_FILENAME} =~ m#/{$folder}(/|\$)#\"\n";
        }
        return $out;
    }

    /** Keep generated websites out of search engines, except public ones allowed to be listed. */
    private static function robotsRules(): string
    {
        $listed = array_keys(array_filter(self::publicSites()));
        $out = "<IfModule mod_headers.c>\n"
            . "    Header always set X-Robots-Tag \"noindex, nofollow\"\n";
        if ($listed) {
            $out .= "    <If \"%{REQUEST_FILENAME} =~ m#/(" . implode('|', $listed) . ")(/|\$)#\">\n"
                . "        Header always unset X-Robots-Tag\n"
                . "    </If>\n";
        }
        return $out . "</IfModule>\n";
    }
}
