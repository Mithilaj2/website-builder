<?php
declare(strict_types=1);

namespace App\Modules\Settings;

use App\Core\Database;
use App\Core\FileSystem;

/**
 * Disk space used by the builder's own files, and safe clean-ups for the parts that only ever grow.
 *
 * The generator already keeps just the last 3 code backups of each website. What piles up over time is:
 * code backups of websites that have since been deleted, snapshots taken when a website was deleted or
 * its template changed, old export packages, and leftovers of interrupted jobs.
 */
final class StorageCleaner
{
    public const EXPORT_DAYS = 30;
    public const SNAPSHOT_DAYS = 90;
    private const TEMP_HOURS = 24;
    /** Folders in storage/temporary that are live caches, not leftovers. */
    private const TEMP_KEEP = ['htmlpurifier', '.gitkeep', '.htaccess'];

    /** Size and count of each group, plus how much each clean-up would free. */
    public static function usage(): array
    {
        $live = self::liveSiteCodes();
        $orphan = $orphanBytes = 0;
        $codeBytes = 0;
        foreach (self::children(STORAGE_PATH . '/backups/sites') as $dir) {
            $size = self::size($dir);
            $codeBytes += $size;
            if (!isset($live[self::siteCode(basename($dir))])) {
                $orphan++;
                $orphanBytes += $size;
            }
        }
        $snapBytes = $oldSnap = $oldSnapBytes = 0;
        $snaps = self::children(STORAGE_PATH . '/backups/websites');
        foreach ($snaps as $f) {
            $size = self::size($f);
            $snapBytes += $size;
            if (filemtime($f) < time() - self::SNAPSHOT_DAYS * 86400) {
                $oldSnap++;
                $oldSnapBytes += $size;
            }
        }
        $old = self::oldExports();
        $temp = self::tempLeftovers();
        return [
            'code' => ['label' => 'Code backups of websites', 'bytes' => $codeBytes, 'count' => count(self::children(STORAGE_PATH . '/backups/sites')),
                'clean' => ['key' => 'orphans', 'count' => $orphan, 'bytes' => $orphanBytes, 'text' => 'Remove code backups of websites that have been deleted']],
            'snapshots' => ['label' => 'Snapshots of deleted websites and template changes', 'bytes' => $snapBytes, 'count' => count($snaps),
                'clean' => ['key' => 'snapshots', 'count' => $oldSnap, 'bytes' => $oldSnapBytes, 'text' => 'Remove snapshots older than ' . self::SNAPSHOT_DAYS . ' days']],
            'exports' => ['label' => 'Export packages (ZIP and SQL)', 'bytes' => self::size(STORAGE_PATH . '/exports'), 'count' => (int) Database::value("SELECT COUNT(*) FROM wb_exports WHERE status = 'done'"),
                'clean' => ['key' => 'exports', 'count' => count($old), 'bytes' => array_sum(array_column($old, 'bytes')), 'text' => 'Remove packages older than ' . self::EXPORT_DAYS . ' days (you can export again at any time)']],
            'templates' => ['label' => 'Template version history', 'bytes' => self::size(STORAGE_PATH . '/backups/templates'), 'count' => (int) Database::value('SELECT COUNT(*) FROM wb_template_versions'),
                'clean' => null],
            'temp' => ['label' => 'Temporary files', 'bytes' => self::size(STORAGE_PATH . '/temporary') + self::size(STORAGE_PATH . '/staging'), 'count' => null,
                'clean' => ['key' => 'temp', 'count' => count($temp), 'bytes' => array_sum(array_map([self::class, 'size'], $temp)), 'text' => 'Remove leftovers of interrupted jobs older than ' . self::TEMP_HOURS . ' hours']],
        ];
    }

    /** Run one clean-up; returns [items removed, bytes freed]. */
    public static function clean(string $key): array
    {
        $n = $bytes = 0;
        if ($key === 'orphans') {
            $live = self::liveSiteCodes();
            foreach (self::children(STORAGE_PATH . '/backups/sites') as $dir) {
                if (!isset($live[self::siteCode(basename($dir))])) {
                    $bytes += self::size($dir);
                    FileSystem::deleteDir($dir);
                    $n++;
                }
            }
        } elseif ($key === 'snapshots') {
            foreach (self::children(STORAGE_PATH . '/backups/websites') as $f) {
                if (is_file($f) && filemtime($f) < time() - self::SNAPSHOT_DAYS * 86400) {
                    $bytes += (int) filesize($f);
                    @unlink($f) && $n++;
                }
            }
        } elseif ($key === 'exports') {
            foreach (self::oldExports() as $e) {
                foreach (['zip_path', 'sql_path'] as $k) {
                    if ($e[$k] && is_file(BASE_PATH . '/' . $e[$k])) {
                        @unlink(BASE_PATH . '/' . $e[$k]);
                    }
                }
                Database::query('DELETE FROM wb_exports WHERE id = ?', [(int) $e['id']]);
                $bytes += $e['bytes'];
                $n++;
            }
        } elseif ($key === 'temp') {
            foreach (self::tempLeftovers() as $p) {
                $bytes += self::size($p);
                is_dir($p) ? FileSystem::deleteDir($p) : @unlink($p);
                $n++;
            }
        } else {
            throw new \InvalidArgumentException('Unknown clean-up.');
        }
        return [$n, $bytes];
    }

    public static function human(int $bytes): string
    {
        $units = ['bytes', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $v = (float) $bytes;
        while ($v >= 1024 && $i < count($units) - 1) {
            $v /= 1024;
            $i++;
        }
        return ($i === 0 ? (string) $bytes : number_format($v, $v < 10 ? 1 : 0)) . ' ' . $units[$i];
    }

    // ------------------------------------------------------------------ helpers

    /** @return array<string, true> site codes of websites that still exist */
    private static function liveSiteCodes(): array
    {
        return array_fill_keys(array_map('strval', array_column(Database::fetchAll('SELECT site_code FROM wb_websites'), 'site_code')), true);
    }

    /** backups/sites/site_000123 → "000123" */
    private static function siteCode(string $folder): string
    {
        return preg_match('/^site_(\d+)$/', $folder, $m) ? $m[1] : '';
    }

    private static function oldExports(): array
    {
        $rows = Database::fetchAll("SELECT id, zip_path, sql_path FROM wb_exports WHERE status <> 'running' AND created_at < ?", [date('Y-m-d H:i:s', time() - self::EXPORT_DAYS * 86400)]);
        foreach ($rows as &$r) {
            $r['bytes'] = 0;
            foreach (['zip_path', 'sql_path'] as $k) {
                if ($r[$k] && is_file(BASE_PATH . '/' . $r[$k])) {
                    $r['bytes'] += (int) filesize(BASE_PATH . '/' . $r[$k]);
                }
            }
        }
        return $rows;
    }

    /** Files and folders in temporary/ and staging/ untouched for a day (caches excluded). */
    private static function tempLeftovers(): array
    {
        $out = [];
        $cut = time() - self::TEMP_HOURS * 3600;
        foreach (['temporary', 'staging'] as $d) {
            foreach (self::children(STORAGE_PATH . "/$d") as $p) {
                if (!in_array(basename($p), self::TEMP_KEEP, true) && @filemtime($p) < $cut) {
                    $out[] = $p;
                }
            }
        }
        return $out;
    }

    /** @return list<string> full paths of the entries in $dir (hidden files skipped) */
    private static function children(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach ((array) scandir($dir) as $e) {
            if ($e !== '' && $e[0] !== '.') {
                $out[] = "$dir/$e";
            }
        }
        return $out;
    }

    private static function size(string $path): int
    {
        if (is_file($path)) {
            return (int) filesize($path);
        }
        if (!is_dir($path)) {
            return 0;
        }
        $total = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $total += $f->getSize();
            }
        }
        return $total;
    }
}
