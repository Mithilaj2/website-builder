<?php
declare(strict_types=1);

namespace App\Modules\Settings;

use App\Core\Activity;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\View;
use App\Modules\Generator\QaAccess;

/** Platform settings (Super Admin): QA access to generated websites, and disk space. */
final class SettingsController
{
    public function index(Request $request): void
    {
        View::render('settings/index', [
            'title' => 'Settings',
            'active' => 'settings',
            'qaUrl' => (string) Settings::get('qa_sites_url', ''),
            'qaDefault' => rtrim(url('generated_websites'), '/'),
            'qaUser' => QaAccess::USER,
            'qaPassword' => QaAccess::password(),
            'scripts' => ['assets/js/pages/settings.js'],
        ]);
    }

    public function update(Request $request): void
    {
        $url = rtrim($request->str('qa_sites_url'), '/');
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#', $url))) {
            Response::fail('Enter a full URL such as https://qa.builder.example.com', ['qa_sites_url' => 'Enter a full http(s) URL, or leave empty for the default.']);
        }
        Settings::set('qa_sites_url', $url ?: null);
        QaAccess::writeFiles();
        Activity::log('settings.updated', null, null, 'QA sites URL: ' . ($url ?: 'default'));
        Response::ok('Settings saved.');
    }

    public function regeneratePassword(Request $request): void
    {
        QaAccess::regenerate();
        Activity::log('settings.qa_password_regenerated');
        Response::ok('A new QA password was generated.', ['redirect' => url('settings')]);
    }

    /** Disk space used by backups, exports and temporary files (JSON, loaded after the page). */
    public function storage(Request $request): void
    {
        $groups = StorageCleaner::usage();
        foreach ($groups as &$g) {
            $g['size'] = StorageCleaner::human((int) $g['bytes']);
            if ($g['clean']) {
                $g['clean']['size'] = StorageCleaner::human((int) $g['clean']['bytes']);
            }
        }
        Response::json(['ok' => true, 'groups' => $groups, 'total' => StorageCleaner::human(array_sum(array_column($groups, 'bytes')))]);
    }

    public function clean(Request $request): void
    {
        $key = $request->str('key');
        if (!in_array($key, ['orphans', 'snapshots', 'exports', 'temp'], true)) {
            Response::fail('Unknown clean-up.');
        }
        [$n, $bytes] = StorageCleaner::clean($key);
        Activity::log('settings.storage_cleaned', null, null, "$key: $n item(s), " . StorageCleaner::human($bytes));
        Response::ok($n ? "Removed $n item" . ($n === 1 ? '' : 's') . ', freeing ' . StorageCleaner::human($bytes) . '.' : 'Nothing to remove.');
    }
}
