<?php
declare(strict_types=1);

namespace SiteRuntime;

/**
 * The API available to template files as $view.
 * Templates never touch the database, request data or the filesystem directly:
 * everything they need comes through this object.
 */
final class View
{
    public array $page = [];
    public array $theme = [];
    /** Result of the last form submission, keyed by form name: ['status' => 'sent'|'error', 'message' => '…'] */
    public array $flash = [];
    private array $cache = [];

    /**
     * @param array{page:string,home:string,theme_asset:string,upload:string,font:string,lib:string} $urls URL patterns
     * @param array{fonts:string,lib:string} $dirs runtime folders (bundled fonts, front-end libraries)
     */
    public function __construct(
        private DataSource $source,
        private string $themeDir,
        private array $manifest,
        private array $urls,
        private array $dirs,
        private bool $preview = false,
    ) {
        $settings = $source->settings();
        $this->theme = Theme::resolve((array) ($manifest['theme']['defaults'] ?? []), (array) ($settings['theme'] ?? []), Theme::fonts($dirs['fonts']));
    }

    // ---------------------------------------------------------------- output helpers

    public function e(mixed $v): string
    {
        return htmlspecialchars(is_scalar($v) ? (string) $v : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Escaped text with line breaks preserved. */
    public function text(mixed $v): string
    {
        return nl2br($this->e($v), false);
    }

    /** Rich text: already sanitised when saved, output as HTML. */
    public function rich(mixed $html): string
    {
        return is_string($html) ? $html : '';
    }

    public function icon(?string $name, string $class = ''): string
    {
        if (!$name || !preg_match('/^bi-[a-z0-9-]+$/', $name)) {
            return '';
        }
        return '<i class="bi ' . $name . ($class !== '' ? ' ' . $this->e($class) : '') . '" aria-hidden="true"></i>';
    }

    // ---------------------------------------------------------------- data

    public function site(?string $key = null, mixed $default = ''): mixed
    {
        $site = (array) ($this->source->settings()['site'] ?? []);
        if ($key === null) {
            return $site;
        }
        $v = $site[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public function setting(string $group, string $key, mixed $default = ''): mixed
    {
        $g = (array) ($this->source->settings()[$group] ?? []);
        return ($g[$key] ?? '') === '' ? $default : $g[$key];
    }

    public function social(): array
    {
        $out = [];
        $icons = ['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'linkedin' => 'bi-linkedin', 'twitter' => 'bi-twitter-x', 'youtube' => 'bi-youtube', 'whatsapp' => 'bi-whatsapp'];
        foreach ((array) ($this->site('social', [])) as $k => $url) {
            if (isset($icons[$k]) && is_string($url) && SectionTypes::validUrl($url)) {
                $out[] = ['network' => $k, 'url' => $url, 'icon' => $icons[$k]];
            }
        }
        return $out;
    }

    /**
     * Menu links for 'header' or 'footer': the custom menu if one was built in the admin,
     * otherwise automatic (active pages marked "show in menu" / "show in footer", in page order).
     * Each item: title, url, active, slug, external.
     */
    public function menu(string $location = 'header'): array
    {
        $pages = [];
        foreach ($this->source->pages() as $p) {
            $pages[(int) $p['id']] = $p;
        }
        $custom = $this->source->menuItems($location);
        $items = [];
        if ($custom) {
            foreach ($custom as $m) {
                if ($m['page_id']) {
                    $p = $pages[(int) $m['page_id']] ?? null;
                    if (!$p || ($p['status'] ?? 'active') !== 'active') {
                        continue;
                    }
                    $items[] = ['title' => $m['label'], 'url' => $this->url((string) $p['slug']), 'active' => ($this->page['id'] ?? null) == $p['id'], 'slug' => $p['slug'], 'external' => false];
                } elseif (SectionTypes::validUrl((string) $m['url'])) {
                    $items[] = ['title' => $m['label'], 'url' => str_starts_with((string) $m['url'], 'page:') ? $this->url(substr((string) $m['url'], 5)) : (string) $m['url'], 'active' => false, 'slug' => null, 'external' => (bool) $m['new_tab']];
                }
            }
            return $items;
        }
        $col = $location === 'footer' ? 'show_in_footer' : 'show_in_menu';
        foreach ($pages as $p) {
            if (($p['status'] ?? 'active') !== 'active' || empty($p[$col])) {
                continue;
            }
            $items[] = ['title' => $p['title'], 'url' => $this->url((string) $p['slug']), 'active' => ($this->page['id'] ?? null) == $p['id'], 'slug' => $p['slug'], 'external' => false];
        }
        return $items;
    }

    // ---------------------------------------------------------------- URLs

    public function url(string $slug = ''): string
    {
        $home = $this->source->homePage();
        if ($slug === '' || ($home && $home['slug'] === $slug)) {
            return $this->urls['home'];
        }
        if (($slug === 'listings' || $slug === ($this->listingConfig()['path'] ?? null)) && $this->listingConfig()) {
            return $this->listingsUrl(); // page:listings (or page:properties…) → the listings page
        }
        return str_replace('{slug}', rawurlencode($slug), $this->urls['page']);
    }

    /** Resolve a link field {text,url} or url string to an href. */
    public function href(mixed $link): string
    {
        $url = is_array($link) ? (string) ($link['url'] ?? '') : (string) $link;
        if ($url === '') {
            return '#';
        }
        if (str_starts_with($url, 'page:')) {
            return $this->e($this->url(substr($url, 5)));
        }
        return SectionTypes::validUrl($url) ? $this->e($url) : '#';
    }

    /** True if a link field has both text and a URL. */
    public function hasLink(mixed $link): bool
    {
        return is_array($link) && trim((string) ($link['text'] ?? '')) !== '' && trim((string) ($link['url'] ?? '')) !== '';
    }

    /** target/rel attributes for external links. */
    public function linkAttrs(mixed $link): string
    {
        $url = is_array($link) ? (string) ($link['url'] ?? '') : (string) $link;
        return preg_match('#^https?://#i', $url) ? ' target="_blank" rel="noopener"' : '';
    }

    /** URL of a file in the template's assets/ folder. */
    public function asset(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_contains($path, '..')) {
            return '';
        }
        $file = $this->themeDir . '/assets/' . $path;
        $v = is_file($file) ? '?v=' . substr(md5((string) filemtime($file)), 0, 8) : '';
        return $this->e(str_replace('{path}', $path, $this->urls['theme_asset']) . $v);
    }

    /** URL of a runtime-provided library file (Bootstrap, Bootstrap Icons) declared in manifest "libraries". */
    public function lib(string $path): string
    {
        $path = ltrim($path, '/');
        return str_contains($path, '..') ? '' : $this->e(str_replace('{path}', $path, $this->urls['lib']));
    }

    /** <link> tags for the CSS of every library the template declares. */
    public function libStyles(): string
    {
        $out = '';
        foreach ($this->libraries() as $lib) {
            foreach ((array) ($lib['css'] ?? []) as $css) {
                $out .= '<link rel="stylesheet" href="' . $this->lib($css) . '">';
            }
        }
        return $out;
    }

    /** <script> tags for the JS of every library the template declares (plus the WhatsApp chat button, when on). */
    public function libScripts(): string
    {
        $out = '';
        foreach ($this->libraries() as $lib) {
            foreach ((array) ($lib['js'] ?? []) as $js) {
                $out .= '<script src="' . $this->lib($js) . '"></script>';
            }
        }
        return $out . $this->whatsappButton();
    }

    /** Floating "Chat on WhatsApp" button (website admin → Settings), linking to wa.me with an optional message. */
    public function whatsappButton(): string
    {
        $x = (array) ($this->source->settings()['extras'] ?? []);
        $num = preg_replace('/\D/', '', (string) $this->site('whatsapp'));
        if (empty($x['whatsapp_button']) || strlen((string) $num) < 8) {
            return '';
        }
        $msg = trim((string) ($x['whatsapp_message'] ?? ''));
        $href = 'https://wa.me/' . $num . ($msg !== '' ? '?text=' . rawurlencode($msg) : '');
        $right = ($x['whatsapp_position'] ?? 'right') !== 'left';
        return '<a class="wb-wa-float" href="' . $this->e($href) . '" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp" title="Chat with us on WhatsApp"'
            . ' style="position:fixed;' . ($right ? 'right' : 'left') . ':18px;bottom:18px;z-index:1050;width:58px;height:58px;border-radius:50%;background:#25D366;color:#fff;'
            . 'display:flex;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,0,0,.22);text-decoration:none">'
            . '<svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true" fill="#fff"><path d="M16.04 3C8.86 3 3.05 8.8 3.05 15.97c0 2.3.6 4.53 1.74 6.5L3 29l6.73-1.76a12.9 12.9 0 0 0 6.3 1.6h.01c7.17 0 13-5.8 13-12.97C29.04 8.8 23.21 3 16.04 3Zm0 23.66h-.01c-1.95 0-3.86-.52-5.53-1.51l-.4-.24-4 1.04 1.07-3.89-.26-.4a10.7 10.7 0 0 1-1.65-5.69c0-5.95 4.85-10.79 10.8-10.79 2.88 0 5.6 1.12 7.63 3.16a10.7 10.7 0 0 1 3.16 7.63c0 5.95-4.85 10.79-10.81 10.79Zm5.92-8.08c-.32-.16-1.92-.95-2.22-1.06-.3-.11-.51-.16-.73.16-.21.32-.84 1.06-1.03 1.27-.19.22-.38.24-.7.08-.32-.16-1.37-.5-2.6-1.6-.96-.86-1.61-1.92-1.8-2.24-.19-.32-.02-.5.14-.66.15-.14.32-.38.48-.56.16-.19.21-.32.32-.54.11-.21.05-.4-.03-.56-.08-.16-.73-1.75-1-2.4-.26-.63-.53-.54-.73-.55h-.62c-.21 0-.56.08-.86.4-.3.32-1.13 1.1-1.13 2.69 0 1.59 1.16 3.12 1.32 3.34.16.21 2.28 3.48 5.53 4.88.77.33 1.37.53 1.84.68.77.25 1.48.21 2.04.13.62-.09 1.92-.78 2.19-1.54.27-.76.27-1.41.19-1.54-.08-.14-.3-.22-.62-.38Z"/></svg></a>';
    }

    /**
     * Search and sharing tags: canonical address, share preview (og:url, og:image, twitter card),
     * Google Search Console verification, Google Analytics, and business details for Google on the homepage.
     */
    private function seoExtras(string $title, string $desc): string
    {
        $x = (array) ($this->source->settings()['extras'] ?? []);
        $origin = (string) ($this->urls['origin'] ?? '');
        $out = '';
        $is404 = ($this->page['page_type'] ?? '') === '404';
        if ($origin !== '' && !$this->preview && !$is404) {
            $uri = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
            $q = isset($_GET['page']) && is_string($_GET['page']) ? '?page=' . rawurlencode($_GET['page']) : '';
            $canonical = $origin . $uri . $q;
            $out .= '<link rel="canonical" href="' . $this->e($canonical) . '"><meta property="og:url" content="' . $this->e($canonical) . '">';
        }
        $image = $this->shareImage();
        if ($image !== '') {
            $abs = preg_match('#^https?://#', $image) ? $image : $origin . $image;
            if (preg_match('#^https?://#', $abs)) {
                $out .= '<meta property="og:image" content="' . $this->e($abs) . '">';
            }
        }
        $out .= '<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . '">';
        $gsc = (string) ($x['gsc_verification'] ?? '');
        if ($gsc !== '' && preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $gsc)) {
            $out .= '<meta name="google-site-verification" content="' . $this->e($gsc) . '">';
        }
        $ga = (string) ($x['ga_id'] ?? '');
        if ($ga !== '' && !$this->preview && preg_match('/^G-[A-Z0-9]{4,15}$/', $ga)) {
            $out .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $ga . '"></script>'
                . "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . $ga . "');</script>";
        }
        if (!empty($this->page['is_home']) && $origin !== '') {
            $out .= $this->businessData($origin);
        }
        return $out;
    }

    /**
     * The picture shown when the page is shared: the page's own image, else its first section image, else the logo.
     * SVG is skipped: WhatsApp, Facebook and LinkedIn previews only show JPEG, PNG, WebP or GIF.
     */
    private function shareImage(): string
    {
        $refs = [(string) ($this->page['og_image'] ?? '')];
        if (!empty($this->page['id'])) {
            foreach ($this->source->sections((int) $this->page['id']) as $sec) {
                $d = (array) ($sec['data'] ?? []);
                foreach (['image', 'background_image'] as $k) {
                    if (!empty($d[$k]) && is_string($d[$k])) {
                        $refs[] = $d[$k];
                    }
                }
            }
        }
        $refs[] = (string) ($this->theme['logo'] ?? '');
        foreach ($refs as $ref) {
            $url = $ref !== '' ? $this->img($ref) : '';
            if ($url !== '' && !preg_match('/\.svg$/i', (string) parse_url($url, PHP_URL_PATH))) {
                return $url;
            }
        }
        return '';
    }

    /** schema.org details for the homepage, so search engines can show the business name, contact and address. */
    private function businessData(string $origin): string
    {
        $address = trim((string) $this->site('address'));
        $d = ['@context' => 'https://schema.org', '@type' => $address !== '' ? 'LocalBusiness' : 'Organization',
            'name' => (string) $this->site('name', 'Website'), 'url' => $origin . rtrim((string) $this->urls['home'], '/') . '/'];
        if (($desc = trim((string) ($this->source->settings()['seo']['description'] ?? ''))) !== '') {
            $d['description'] = $desc;
        }
        $logo = $this->logo();
        if ($logo !== '') {
            $d['logo'] = preg_match('#^https?://#', $logo) ? $logo : $origin . $logo;
            if ($d['@type'] === 'LocalBusiness') {
                $d['image'] = $d['logo'];
            }
        }
        foreach (['phone' => 'telephone', 'email' => 'email'] as $k => $prop) {
            if (($v = trim((string) $this->site($k))) !== '') {
                $d[$prop] = $v;
            }
        }
        if ($address !== '') {
            $d['address'] = ['@type' => 'PostalAddress', 'streetAddress' => preg_replace('/\s*\n\s*/', ', ', $address)];
        }
        $social = (array) ($this->site('social') ?: []);
        unset($social['whatsapp']);
        $same = array_values(array_filter(array_map('strval', $social), static fn ($u) => str_starts_with($u, 'https://')));
        if ($same) {
            $d['sameAs'] = $same;
        }
        return '<script type="application/ld+json">' . json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }

    private function libraries(): array
    {
        $all = json_decode((string) @file_get_contents($this->libDir() . '/libraries.json'), true) ?: [];
        return array_intersect_key($all, array_flip((array) ($this->manifest['libraries'] ?? [])));
    }

    private function libDir(): string
    {
        return $this->dirs['lib'];
    }

    // ---------------------------------------------------------------- listings (properties, packages, rooms…)

    /** The template's listings definition (normalised), or null if it has none. */
    public function listingConfig(): ?array
    {
        if (!array_key_exists('_listings', $this->cache)) {
            try {
                $this->cache['_listings'] = !empty($this->manifest['listings']) ? Listings\ListingService::normalise((array) $this->manifest['listings']) : null;
            } catch (\InvalidArgumentException) {
                $this->cache['_listings'] = null;
            }
        }
        return $this->cache['_listings'];
    }

    public function listingsEnabled(): bool
    {
        return $this->listingConfig() !== null;
    }

    /** URL of the listings page, optionally filtered (['c' => 'villas', 'a' => ['bedrooms' => 3]]). Not escaped. */
    public function listingsUrl(array $query = []): string
    {
        $base = (string) ($this->urls['listings'] ?? '');
        $cfg = $this->listingConfig();
        if ($base === '' || !$cfg) {
            return '#';
        }
        return str_replace('{path}', $cfg['path'], $base) . ($query ? '?' . http_build_query($query) : '');
    }

    public function listingUrl(array $item): string
    {
        $base = $this->listingsUrl();
        return $base === '#' ? '#' : $base . '/' . rawurlencode((string) ($item['slug'] ?? ''));
    }

    /** Listings for a section. Options: category (slug), featured (bool), sort (new|price_asc|price_desc), limit, include_closed. */
    public function listings(array $opts = []): array
    {
        $cfg = $this->listingConfig();
        return $cfg ? $this->source->listings(array_intersect_key($opts, array_flip(['category', 'featured', 'sort', 'limit', 'include_closed'])), (array) $this->manifest['listings']) : [];
    }

    public function listingCategories(): array
    {
        return $this->listingConfig() ? $this->source->listingCategories() : [];
    }

    public function listingLocations(): array
    {
        return $this->listingConfig() ? $this->source->listingLocations() : [];
    }

    /** ₹ price in the listings' format (e.g. ₹85 Lakh / ₹1.2 Cr for real estate). */
    public function listingPrice(mixed $paise): string
    {
        return Listings\ListingService::price((int) $paise, $this->listingConfig()['price_format'] ?? 'inr');
    }

    // ---------------------------------------------------------------- shop

    /** True when this website's shop is switched on (and the shop pages exist here, i.e. not in a builder preview). */
    public function shopEnabled(): bool
    {
        return !empty($this->source->settings()['shop']['enabled']);
    }

    /** URL of a shop page: '' (all products), 'cart', 'checkout', 'product/{slug}'; optional query (e.g. ['c' => 'lamps']). Not escaped. */
    public function shopUrl(string $sub = '', array $query = []): string
    {
        $base = (string) ($this->urls['shop'] ?? '');
        if ($base === '') {
            return '#';
        }
        return $base . ($sub !== '' ? '/' . ltrim($sub, '/') : '') . ($query ? '?' . http_build_query($query) : '');
    }

    public function productUrl(array $product): string
    {
        return $this->shopUrl('product/' . rawurlencode((string) ($product['slug'] ?? '')));
    }

    public function categoryUrl(array $category): string
    {
        return $this->shopUrl('', ['c' => (string) ($category['slug'] ?? '')]);
    }

    /** ₹ amount from paise, Indian digit grouping: ₹1,299 or ₹1,299.50 */
    public function money(mixed $paise): string
    {
        return '₹' . Shop\ShopService::money((int) $paise);
    }

    /** Hidden-field value for forms that post to the cart (add to cart buttons). Empty in previews. */
    public function shopToken(): string
    {
        $key = (string) ($this->urls['form_key'] ?? '');
        if ($key === '' || $this->preview) {
            return '';
        }
        $ts = (string) time();
        return $ts . '.' . hash_hmac('sha256', 'shop|' . $ts, $key);
    }

    /** Number of items in the visitor's cart (0 in previews). */
    public function cartCount(): int
    {
        return (int) ($this->urls['cart_count'] ?? 0);
    }

    /**
     * Products for a section. Options: category (slug), featured (bool), sort (featured|new|price_asc|price_desc), limit (1–60).
     * Each product: id, name, slug, image, gallery, price, compare_price, display_price, price_from, discount_pct, in_stock, badge, category_name …
     */
    public function products(array $opts = []): array
    {
        return $this->source->products(array_intersect_key($opts, array_flip(['category', 'featured', 'sort', 'limit'])));
    }

    /** Active product categories (id, name, slug, description, image, product_count). */
    public function productCategories(): array
    {
        return $this->source->productCategories();
    }

    /** False in the builder preview: forms are shown but submissions only work on the published site. */
    public function formsEnabled(): bool
    {
        return !$this->preview && ($this->urls['form'] ?? '') !== '';
    }

    public function formAction(string $form = 'contact'): string
    {
        return $this->e(str_replace('{form}', rawurlencode($form), (string) ($this->urls['form'] ?? '')));
    }

    /**
     * Hidden fields every public form must include: a signed timestamp token (stateless CSRF +
     * "submitted too fast" trap), a honeypot field, and the page to return to.
     */
    public function formGuard(): string
    {
        $key = (string) ($this->urls['form_key'] ?? '');
        if ($key === '' || !$this->formsEnabled()) {
            return '';
        }
        $ts = (string) time();
        $token = $ts . '.' . hash_hmac('sha256', 'form|' . $ts, $key);
        return '<input type="hidden" name="_t" value="' . $this->e($token) . '">'
            . '<input type="hidden" name="_back" value="' . $this->e($this->page['slug'] ?? '') . '">'
            . '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave this empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
    }

    /** Status of the last submission of a form (after the redirect), or null. */
    public function formStatus(string $form = 'contact'): ?array
    {
        return $this->flash[$form] ?? null;
    }

    /**
     * URL for an image reference: "uploads/…" (site media) or "theme:images/…" (template asset).
     * Returns $fallback (a theme: reference or '') when empty.
     */
    public function img(mixed $ref, string $fallback = ''): string
    {
        $ref = is_string($ref) && $ref !== '' ? $ref : $fallback;
        if ($ref === '' || str_contains($ref, '..')) {
            return '';
        }
        if (str_starts_with($ref, 'theme:')) {
            return $this->asset(substr($ref, 6));
        }
        if (str_starts_with($ref, 'uploads/')) {
            return $this->e(str_replace('{path}', substr($ref, 8), $this->urls['upload']));
        }
        return '';
    }

    /** Alt text recorded in the media library for an uploaded image, or $default. */
    public function alt(mixed $ref, string $default = ''): string
    {
        $alts = $this->source->mediaAlt();
        return $this->e(is_string($ref) && isset($alts[$ref]) && $alts[$ref] !== '' ? $alts[$ref] : $default);
    }

    // ---------------------------------------------------------------- composition

    public function partial(string $name, array $vars = []): string
    {
        if (!preg_match('/^[a-z0-9_\-]+$/', $name)) {
            return '';
        }
        $file = $this->themeDir . '/partials/' . $name . '.php';
        return is_file($file) ? $this->capture($file, $vars) : '';
    }

    /**
     * Attributes for a section's root element: anchor id, classes and background styles.
     * Usage in a section view: <section <?= $view->attrs($section, 'about') ?>>
     */
    public function attrs(array $section, string $class = ''): string
    {
        $style = (array) ($section['style'] ?? []);
        $classes = ['wb-section', 'wb-' . preg_replace('/[^a-z0-9_]/', '', (string) ($section['section_type'] ?? ''))];
        if ($class !== '') {
            $classes[] = $class;
        }
        $pad = $style['padding'] ?? 'md';
        if (in_array($pad, ['none', 'sm', 'md', 'lg'], true)) {
            $classes[] = 'wb-pad-' . $pad;
        }
        $tone = $style['tone'] ?? 'auto';
        if (in_array($tone, ['light', 'dark'], true)) {
            $classes[] = 'wb-tone-' . $tone;
        }
        $css = [];
        if (!empty($style['bg_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $style['bg_color'])) {
            $css[] = 'background-color:' . $style['bg_color'];
            $classes[] = 'wb-has-bg';
        }
        if (!empty($style['bg_image']) && ($url = $this->img($style['bg_image'])) !== '') {
            $css[] = "background-image:url('" . $url . "')";
            $css[] = 'background-size:cover;background-position:center';
            $classes[] = 'wb-has-bg-image';
        }
        $overlay = (int) ($style['overlay'] ?? 0);
        if ($overlay > 0) {
            $css[] = '--wb-overlay:' . min(90, $overlay) / 100;
            $classes[] = 'wb-has-overlay';
        }
        $anchor = (string) ($style['anchor'] ?? '');
        $id = preg_match('/^[a-z][a-z0-9-]{0,40}$/', $anchor) ? $anchor : 'section-' . (int) ($section['id'] ?? 0);
        $out = 'id="' . $this->e($id) . '" class="' . $this->e(implode(' ', $classes)) . '"';
        if ($css) {
            $out .= ' style="' . $this->e(implode(';', $css)) . '"';
        }
        if ($this->preview) {
            $out .= ' data-wb-section="' . (int) ($section['id'] ?? 0) . '"';
        }
        return $out;
    }

    /** <head> contents: title, meta, favicon and the theme stylesheet (fonts + CSS variables). */
    public function head(): string
    {
        $seo = (array) ($this->source->settings()['seo'] ?? []);
        $siteName = (string) $this->site('name', 'Website');
        $title = trim((string) ($this->page['seo_title'] ?? ''));
        if ($title === '') {
            $title = !empty($this->page['is_home'])
                ? $siteName . ((string) $this->site('tagline') !== '' ? ' – ' . $this->site('tagline') : '')
                : ($this->page['title'] ?? '') . ' | ' . $siteName;
        }
        $desc = trim((string) ($this->page['seo_description'] ?? '')) ?: (string) ($seo['description'] ?? '');
        $keywords = trim((string) ($this->page['seo_keywords'] ?? '')) ?: (string) ($seo['keywords'] ?? '');
        $out = '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        $out .= '<title>' . $this->e($title) . '</title>';
        if ($desc !== '') {
            $out .= '<meta name="description" content="' . $this->e($desc) . '">';
        }
        if ($keywords !== '') {
            $out .= '<meta name="keywords" content="' . $this->e($keywords) . '">';
        }
        $out .= '<meta property="og:title" content="' . $this->e($title) . '"><meta property="og:type" content="website">';
        $out .= '<meta property="og:site_name" content="' . $this->e($siteName) . '">';
        if ($desc !== '') {
            $out .= '<meta property="og:description" content="' . $this->e($desc) . '">';
        }
        if ($this->preview) {
            $out .= '<meta name="robots" content="noindex, nofollow">';
        } elseif (($this->page['robots'] ?? null) === 'noindex') {
            $out .= '<meta name="robots" content="noindex">';
        }
        $out .= $this->seoExtras($title, $desc);
        $fav = $this->img($this->theme['favicon'] ?? '');
        if ($fav !== '') {
            $out .= '<link rel="icon" href="' . $fav . '">';
        }
        $out .= '<style id="wb-theme">' . Theme::css($this->theme, Theme::fonts($this->dirs['fonts']), $this->urls['font']) . '</style>';
        return $out;
    }

    /** Classes for <body>: button, header and footer styles chosen in the theme customiser. */
    public function bodyClass(string $extra = ''): string
    {
        $c = ['wb-btn-' . $this->theme['button_style']];
        foreach (['header_style' => 'wb-header-', 'footer_style' => 'wb-footer-'] as $k => $prefix) {
            $v = (string) ($this->theme[$k] ?? '');
            if (preg_match('/^[a-z0-9-]+$/', $v)) {
                $c[] = $prefix . $v;
            }
        }
        if ($extra !== '') {
            $c[] = $extra;
        }
        return $this->e(implode(' ', $c));
    }

    public function logo(): string
    {
        return $this->img($this->theme['logo'] ?? '');
    }

    public function isPreview(): bool
    {
        return $this->preview;
    }

    public function year(): string
    {
        return date('Y');
    }

    /** Include a template file in an isolated scope with $view and the given variables. */
    public function capture(string $file, array $vars): string
    {
        $vars['view'] = $this;
        $vars['site'] ??= $this->site();
        $vars['page'] ??= $this->page;
        ob_start();
        try {
            (static function (string $__file, array $__vars): void {
                extract($__vars, EXTR_SKIP);
                include $__file;
            })($file, $vars);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
