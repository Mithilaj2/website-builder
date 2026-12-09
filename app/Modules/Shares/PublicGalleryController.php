<?php
declare(strict_types=1);

namespace App\Modules\Shares;

use App\Core\Activity;
use App\Core\Database;
use App\Core\FileSystem;
use App\Core\Logger;
use App\Core\Mail;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Websites\AssetStreamer;
use SiteRuntime\ArraySource;
use SiteRuntime\Renderer;
use SiteRuntime\SectionTypes;
use SiteRuntime\Seeder;

/**
 * The pages a client sees through a share link (no builder login):
 *   t/{token}                 the templates of the link, with pictures
 *   t/{token}/view/{id}       a template's live demo
 *   t/{token}/pick            "I like this design" (name, phone, note)
 * plus the files the live demo needs. Nothing else from the builder is reachable.
 */
final class PublicGalleryController
{
    private const PICKS_PER_IP_HOUR = 20;
    private const PICKS_PER_LINK_DAY = 60;

    public function gallery(Request $request): void
    {
        $share = $this->share($request);
        Database::query('UPDATE wb_template_shares SET views = views + 1, last_viewed_at = ? WHERE id = ?', [now(), $share['id']]);
        $templates = ShareService::templates($share);
        foreach ($templates as &$t) {
            $t['image_url'] = $t['preview_image'] ? asset($t['preview_image']) : null;
            $t['demo_url'] = url("t/{$share['token']}/view/{$t['id']}");
        }
        unset($t);
        $this->headers();
        View::render('shares/gallery', [
            'title' => $share['title'],
            'share' => $share,
            'templates' => $templates,
            'company' => $this->company(),
        ], 'share');
    }

    public function view(Request $request): void
    {
        $share = $this->share($request);
        $tpl = ShareService::template($share, (int) $request->params['id']);
        $row = $tpl ? Database::fetch('SELECT * FROM wb_templates WHERE id = ?', [$tpl['id']]) : null;
        $dir = $row ? FileSystem::within(TEMPLATES_PATH, BASE_PATH . '/' . $row['folder_path']) : null;
        if (!$tpl || $dir === null || !is_file("$dir/manifest.json")) {
            $this->notFound();
        }
        $manifest = json_decode((string) file_get_contents("$dir/manifest.json"), true) ?: [];
        $demo = is_file("$dir/demo.json") ? (json_decode((string) file_get_contents("$dir/demo.json"), true) ?: []) : [];
        $seed = Seeder::build($manifest, new SectionTypes(RUNTIME_PATH . '/section-types', $dir, $manifest), $demo);
        $id = (int) $tpl['id'];
        $base = "t/{$share['token']}";
        $urls = [
            'home' => url("$base/view/$id"),
            'page' => url("$base/view/$id") . '?page={slug}',
            'theme_asset' => url("$base/asset/$id/{path}"),
            'upload' => url("$base/asset/$id/{path}"),
            'font' => url("$base/runtime/fonts/{path}"),
            'lib' => url("$base/runtime/lib/{path}"),
            'form' => '', // forms in a demo send nothing
        ];
        $renderer = new Renderer(ArraySource::fromSeed($seed), $dir, $manifest, $urls, ['fonts' => RUNTIME_PATH . '/fonts', 'lib' => RUNTIME_PATH . '/assets/lib'], true);
        $out = $renderer->render($request->str('page'));
        $bar = View::capture('shares/demo-bar', [
            'share' => $share,
            'template' => $tpl,
            'galleryUrl' => ShareService::url($share['token']),
        ]);
        $html = (string) $out['html'];
        $html = stripos($html, '</body>') !== false ? substr_replace($html, $bar . '</body>', strripos($html, '</body>'), 7) : $html . $bar;
        $this->headers();
        http_response_code((int) $out['status']);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    /** Files from the template's assets/ folder, only for templates the link shows. */
    public function asset(Request $request): void
    {
        $share = $this->share($request, false);
        $tpl = ShareService::template($share, (int) $request->params['id']);
        $row = $tpl ? Database::fetch('SELECT folder_path FROM wb_templates WHERE id = ?', [$tpl['id']]) : null;
        $base = $row ? BASE_PATH . '/' . $row['folder_path'] . '/assets' : '';
        $file = ($base !== '' && is_dir($base)) ? FileSystem::within($base, $base . '/' . $request->params['path']) : null;
        if ($file === null || !is_file($file)) {
            Response::abort(404, 'File not found.');
        }
        AssetStreamer::send($file);
    }

    public function font(Request $request): void
    {
        $this->share($request, false);
        $this->runtimeFile(RUNTIME_PATH . '/fonts', (string) $request->params['path']);
    }

    public function lib(Request $request): void
    {
        $this->share($request, false);
        $this->runtimeFile(RUNTIME_PATH . '/assets/lib', (string) $request->params['path']);
    }

    /** The client picks a design they like. */
    public function pick(Request $request): void
    {
        $share = $this->share($request, false);
        if ($share['closed']) {
            Response::fail('This link has expired. Please ask us for a new one.');
        }
        if (!(int) $share['allow_picks']) {
            Response::fail('Choosing designs is turned off for this link.');
        }
        $tpl = ShareService::template($share, $request->int('template_id'));
        if (!$tpl) {
            Response::fail('This design is no longer available.');
        }
        $v = Validator::make($request->all(), [
            'name' => 'required|max:120',
            'phone' => 'required|phone',
            'email' => 'email|max:190',
            'note' => 'max:1000',
        ], ['name' => 'Your name', 'phone' => 'Mobile number', 'email' => 'Email', 'note' => 'Note']);
        if ($v->fails()) {
            Response::fail('Please check the highlighted fields.', $v->errors());
        }
        $ip = $request->ip();
        $recentIp = (int) Database::value('SELECT COUNT(*) FROM wb_template_share_picks WHERE ip = ? AND created_at > ?', [$ip, date('Y-m-d H:i:s', time() - 3600)]);
        $recentLink = (int) Database::value('SELECT COUNT(*) FROM wb_template_share_picks WHERE share_id = ? AND created_at > ?', [$share['id'], date('Y-m-d H:i:s', time() - 86400)]);
        if ($recentIp >= self::PICKS_PER_IP_HOUR || $recentLink >= self::PICKS_PER_LINK_DAY) {
            Response::json(['ok' => false, 'message' => 'Too many choices sent. Please try again later or call us.'], 429);
        }
        $data = [
            'share_id' => (int) $share['id'],
            'template_id' => (int) $tpl['id'],
            'name' => $request->str('name'),
            'phone' => $request->str('phone'),
            'email' => $request->str('email'),
            'note' => $request->str('note'),
            'ip' => $ip,
            'created_at' => now(),
        ];
        $pickId = Database::insert('wb_template_share_picks', $data);
        Activity::log('share.picked', 'template_share', (int) $share['id'], "Client {$data['name']} chose {$tpl['name']} ({$tpl['code']}) via “{$share['title']}”");
        $this->notify($share, $tpl, $data);
        Response::ok('Thank you! We have your choice of “' . $tpl['name'] . '” and will call you shortly.', ['id' => $pickId]);
    }

    // ------------------------------------------------------------------

    private function share(Request $request, bool $pageWhenClosed = true): array
    {
        $share = ShareService::open((string) $request->params['token']);
        if (!$share) {
            $this->notFound();
        }
        if ($share['closed'] && $pageWhenClosed) {
            $this->headers();
            http_response_code(410);
            View::render('shares/closed', ['title' => 'Link expired', 'company' => $this->company()], 'share');
            exit;
        }
        return $share;
    }

    private function notFound(): never
    {
        $this->headers();
        http_response_code(404);
        View::render('shares/closed', ['title' => 'Link not found', 'company' => $this->company(), 'missing' => true], 'share');
        exit;
    }

    /** Keep share pages out of search engines, and the link out of other sites' logs. */
    private function headers(): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
    }

    private function runtimeFile(string $base, string $path): void
    {
        $file = FileSystem::within($base, $base . '/' . $path);
        if ($file === null || !is_file($file)) {
            Response::abort(404, 'File not found.');
        }
        AssetStreamer::send($file);
    }

    private function company(): array
    {
        return ['name' => 'Channel Softech (P) Ltd.', 'logo' => asset('assets/images/logo-sm.png')];
    }

    private function notify(array $share, array $tpl, array $pick): void
    {
        $to = (string) Database::value('SELECT email FROM wb_users WHERE id = ? AND status = ?', [(int) $share['created_by'], 'active']);
        if ($to === '') {
            return;
        }
        $link = url('template-shares');
        $rows = [
            'Design' => "{$tpl['name']} ({$tpl['code']}, {$tpl['category_name']})",
            'Link' => $share['title'],
            'Name' => $pick['name'],
            'Mobile' => $pick['phone'],
            'Email' => $pick['email'] ?: '—',
            'Note' => $pick['note'] ?: '—',
        ];
        $html = '<p>A client chose a design through a shared link.</p><table cellpadding="4">';
        $text = "A client chose a design through a shared link.\n\n";
        foreach ($rows as $k => $v) {
            $html .= '<tr><td><b>' . e($k) . '</b></td><td>' . nl2br(e((string) $v)) . '</td></tr>';
            $text .= "$k: $v\n";
        }
        $html .= '</table><p><a href="' . e($link) . '">Open shared links in the builder</a></p>';
        try {
            Mail::send($to, 'Design chosen: ' . $tpl['name'] . ' — ' . $pick['name'], $html, $text . "\n$link\n");
        } catch (\Throwable $e) {
            Logger::error('Share pick email not sent: ' . $e->getMessage());
        }
    }
}
