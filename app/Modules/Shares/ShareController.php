<?php
declare(strict_types=1);

namespace App\Modules\Shares;

use App\Core\Activity;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;

/** Builder side of template share links: create, list, switch off; see what clients chose. */
final class ShareController
{
    public function index(Request $request): void
    {
        $links = Database::fetchAll(
            "SELECT s.*, c.name AS category_name, cl.business_name AS client_name, u.name AS created_by_name,
                    (SELECT COUNT(*) FROM wb_template_share_picks p WHERE p.share_id = s.id) AS picks
             FROM wb_template_shares s
             LEFT JOIN wb_categories c ON c.id = s.category_id
             LEFT JOIN wb_clients cl ON cl.id = s.client_id
             LEFT JOIN wb_users u ON u.id = s.created_by
             ORDER BY s.id DESC LIMIT 200"
        );
        foreach ($links as &$l) {
            $l['url'] = ShareService::url($l['token']);
            $l['state'] = $l['revoked_at'] ? 'off' : (($l['expires_at'] && strtotime((string) $l['expires_at']) < time()) ? 'expired' : 'open');
        }
        unset($l);
        $picks = Database::fetchAll(
            "SELECT p.*, t.name AS template_name, t.code AS template_code, t.id AS template_id, s.title AS share_title, cl.business_name AS client_name
             FROM wb_template_share_picks p
             JOIN wb_template_shares s ON s.id = p.share_id
             LEFT JOIN wb_templates t ON t.id = p.template_id
             LEFT JOIN wb_clients cl ON cl.id = s.client_id
             ORDER BY p.id DESC LIMIT 200"
        );
        View::render('shares/index', [
            'title' => 'Shared designs',
            'active' => 'template-shares',
            'links' => $links,
            'picks' => $picks,
            'categories' => Database::fetchAll("SELECT c.id, c.name, (SELECT COUNT(*) FROM wb_templates t WHERE t.category_id = c.id AND t.status = 'active') AS n FROM wb_categories c WHERE c.status = 'active' ORDER BY c.sort_order, c.name"),
            'clients' => Database::fetchAll("SELECT id, business_name FROM wb_clients WHERE status = 'active' ORDER BY business_name"),
            'scripts' => ['assets/js/pages/template-shares.js'],
        ]);
    }

    public function store(Request $request): void
    {
        $v = Validator::make($request->all(), ['title' => 'required|max:150'], ['title' => 'Title']);
        if ($v->fails()) {
            Response::fail('Please check the highlighted fields.', $v->errors());
        }
        $categoryId = $request->int('category_id') ?: null;
        if ($categoryId && !Database::value("SELECT id FROM wb_categories WHERE id = ? AND status = 'active'", [$categoryId])) {
            Response::fail('Choose a category.', ['category_id' => 'Choose an active category.']);
        }
        $clientId = $request->int('client_id') ?: null;
        if ($clientId && !Database::value('SELECT id FROM wb_clients WHERE id = ?', [$clientId])) {
            Response::fail('Choose a client.', ['client_id' => 'Choose a client from the list.']);
        }
        $days = $request->int('expires_days', 30);
        if (!in_array($days, ShareService::EXPIRY_DAYS, true)) {
            Response::fail('Choose how long the link works.', ['expires_days' => 'Choose how long the link works.']);
        }
        $token = ShareService::newToken();
        $id = Database::insert('wb_template_shares', [
            'token' => $token,
            'title' => $request->str('title'),
            'category_id' => $categoryId,
            'client_id' => $clientId,
            'allow_picks' => $request->str('allow_picks') === '1' ? 1 : 0,
            'expires_at' => $days ? date('Y-m-d 23:59:59', strtotime("+$days days")) : null,
            'created_by' => Auth::id(),
            'created_at' => now(),
        ]);
        $share = ShareService::open($token);
        $count = count(ShareService::templates($share));
        Activity::log('share.created', 'template_share', $id, $request->str('title') . ' (' . ($share['category_name'] ?: 'all categories') . ", $count designs)");
        Response::ok('Link created.', ['id' => $id, 'url' => ShareService::url($token), 'title' => $share['title'], 'templates' => $count]);
    }

    public function revoke(Request $request): void
    {
        $s = Database::fetch('SELECT id, title, revoked_at FROM wb_template_shares WHERE id = ?', [$request->params['id']]);
        if (!$s) {
            Response::fail('Link not found.', [], 404);
        }
        if (!$s['revoked_at']) {
            Database::update('wb_template_shares', ['revoked_at' => now()], (int) $s['id']);
            Activity::log('share.revoked', 'template_share', (int) $s['id'], $s['title']);
        }
        Response::ok('Link switched off. The client can no longer open it.', ['reload' => true]);
    }
}
