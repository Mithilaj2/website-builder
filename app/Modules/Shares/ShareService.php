<?php
declare(strict_types=1);

namespace App\Modules\Shares;

use App\Core\Database;

/**
 * Template share links: a link the team sends to a client so they can browse the active templates
 * (all of them, or one category), open live demos and pick the designs they like.
 * The link shows templates only: no other builder data is reachable through it.
 */
final class ShareService
{
    public const EXPIRY_DAYS = [7, 30, 90, 0]; // 0 = never

    /** A link that is open (not revoked, not expired), or null. */
    public static function open(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9]{32}$/', $token)) {
            return null;
        }
        $s = Database::fetch(
            'SELECT s.*, c.name AS category_name FROM wb_template_shares s LEFT JOIN wb_categories c ON c.id = s.category_id WHERE s.token = ?',
            [$token]
        );
        if (!$s || !hash_equals((string) $s['token'], $token)) {
            return null;
        }
        $s['closed'] = $s['revoked_at'] !== null || ($s['expires_at'] !== null && strtotime((string) $s['expires_at']) < time());
        return $s;
    }

    /** Active templates the link may show, in catalogue order. */
    public static function templates(array $share): array
    {
        $sql = "SELECT t.id, t.code, t.name, t.description, t.preview_image, c.name AS category_name
                FROM wb_templates t JOIN wb_categories c ON c.id = t.category_id
                WHERE t.status = 'active' AND c.status = 'active'";
        $params = [];
        if ($share['category_id']) {
            $sql .= ' AND t.category_id = ?';
            $params[] = (int) $share['category_id'];
        }
        return Database::fetchAll($sql . ' ORDER BY c.sort_order, c.name, t.code', $params);
    }

    /** One template the link may show, or null. */
    public static function template(array $share, int $templateId): ?array
    {
        foreach (self::templates($share) as $t) {
            if ((int) $t['id'] === $templateId) {
                return $t;
            }
        }
        return null;
    }

    public static function newToken(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $t = '';
        for ($i = 0; $i < 32; $i++) {
            $t .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $t;
    }

    public static function url(string $token): string
    {
        return url('t/' . $token);
    }
}
