<?php
declare(strict_types=1);

namespace SiteRuntime;

/**
 * sitemap.xml and robots.txt for a generated website, so search engines find every public page:
 * published pages, the listing index and each listing, and the shop with its categories and products.
 */
final class Sitemap
{
    /**
     * @param string $origin e.g. https://example.com
     * @param array  $urls   the website's URL patterns (Site::urls()): page, listings, shop…
     */
    public function __construct(private Db $db, private array $manifest, private string $origin, private array $urls)
    {
    }

    public function xml(): string
    {
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($this->entries() as [$loc, $mod]) {
            $out .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>' . ($mod ? '<lastmod>' . substr((string) $mod, 0, 10) . '</lastmod>' : '') . "</url>\n";
        }
        return $out . "</urlset>\n";
    }

    public static function robots(string $sitemapUrl, string $basePath): string
    {
        return "User-agent: *\nDisallow: " . ($basePath === '' ? '' : $basePath) . "/admin\nAllow: /\n\nSitemap: $sitemapUrl\n";
    }

    /** @return list<array{0:string,1:?string}> absolute address and last-modified time */
    public function entries(): array
    {
        $abs = fn (string $u): string => preg_match('#^https?://#', $u) ? $u : $this->origin . $u;
        $out = [];
        $t = $this->db->t('pages');
        foreach ($this->db->fetchAll("SELECT slug, is_home, updated_at FROM $t WHERE status = 'active' ORDER BY is_home DESC, sort_order, id") as $p) {
            $out[] = [$abs((int) $p['is_home'] === 1 ? $this->urls['home'] : str_replace('{slug}', rawurlencode((string) $p['slug']), $this->urls['page'])), $p['updated_at']];
        }
        $path = (string) ($this->manifest['listings']['path'] ?? '');
        if ($path !== '' && in_array($path, Listings\ListingService::PATHS, true) && $this->hasTable('listings')) {
            $base = str_replace('{path}', $path, $this->urls['listings']);
            $out[] = [$abs($base), null];
            foreach ($this->db->fetchAll('SELECT slug, updated_at FROM ' . $this->db->t('listings') . " WHERE status <> 'draft' ORDER BY sort_order, id") as $l) {
                $out[] = [$abs($base . '/' . rawurlencode((string) $l['slug'])), $l['updated_at']];
            }
        }
        if ($this->shopOn()) {
            $shop = (string) $this->urls['shop'];
            $out[] = [$abs($shop), null];
            foreach ($this->db->fetchAll('SELECT slug FROM ' . $this->db->t('product_categories') . " WHERE status = 'active' ORDER BY sort_order, name") as $c) {
                $out[] = [$abs($shop . '?c=' . rawurlencode((string) $c['slug'])), null];
            }
            foreach ($this->db->fetchAll('SELECT slug, updated_at FROM ' . $this->db->t('products') . " WHERE status = 'active' ORDER BY sort_order, id") as $p) {
                $out[] = [$abs($shop . '/product/' . rawurlencode((string) $p['slug'])), $p['updated_at']];
            }
        }
        return $out;
    }

    private function shopOn(): bool
    {
        if (!in_array('ecommerce', (array) ($this->manifest['features'] ?? []), true) || !$this->hasTable('products')) {
            return false;
        }
        return (new Shop\ShopService($this->db))->enabled();
    }

    private function hasTable(string $name): bool
    {
        try {
            $this->db->fetch('SELECT 1 FROM ' . $this->db->t($name) . ' LIMIT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
