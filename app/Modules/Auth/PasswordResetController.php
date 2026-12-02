<?php
declare(strict_types=1);

namespace App\Modules\Auth;

use App\Core\Activity;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Mail;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;

/**
 * "Forgot password" for builder users. A request emails a one-hour, single-use link; only a hash of the
 * token is stored. The reply never says whether an email address has an account, and requests are
 * limited per address and per IP so the form cannot be used to flood a mailbox.
 */
final class PasswordResetController
{
    public const MINUTES = 60;
    private const PER_EMAIL_PER_HOUR = 3;
    private const PER_IP_PER_HOUR = 10;

    public function showRequest(Request $request): void
    {
        if (Auth::check()) {
            Response::redirect('');
        }
        View::render('auth/forgot', ['title' => 'Forgot password'], 'auth');
    }

    public function request(Request $request): void
    {
        $v = Validator::make($request->all(), ['email' => 'required|email|max:190']);
        if ($v->fails()) {
            Response::fail('Please enter the email address you sign in with.', $v->errors());
        }
        $email = strtolower($request->str('email'));
        $ip = $request->ip();
        $hour = date('Y-m-d H:i:s', time() - 3600);
        $byIp = (int) Database::value('SELECT COUNT(*) FROM wb_password_resets WHERE ip = ? AND created_at >= ?', [$ip, $hour]);
        if ($byIp >= self::PER_IP_PER_HOUR) {
            Response::fail('Too many requests. Please wait an hour and try again.', [], 429);
        }
        $byEmail = (int) Database::value('SELECT COUNT(*) FROM wb_password_resets WHERE email = ? AND created_at >= ?', [$email, $hour]);
        $user = Database::fetch("SELECT id, name, email FROM wb_users WHERE email = ? AND status = 'active'", [$email]);
        $row = ['user_id' => $user['id'] ?? null, 'email' => substr($email, 0, 190), 'ip' => $ip, 'created_at' => now()];
        if ($user && $byEmail < self::PER_EMAIL_PER_HOUR) {
            $token = bin2hex(random_bytes(32));
            // A new link replaces any earlier one that has not been used.
            Database::query('UPDATE wb_password_resets SET token_hash = NULL WHERE user_id = ? AND used_at IS NULL', [(int) $user['id']]);
            Database::insert('wb_password_resets', $row + ['token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + self::MINUTES * 60)]);
            $link = url('reset-password') . '?token=' . $token;
            try {
                Mail::send($user['email'], 'Reset your Website Builder password', self::html((string) $user['name'], $link), self::text((string) $user['name'], $link));
                Activity::log('password.reset_requested', 'user', (int) $user['id'], null, (int) $user['id']);
            } catch (\RuntimeException $e) {
                Logger::error('Password reset email failed', ['user' => (int) $user['id'], 'error' => $e->getMessage()]);
                Response::fail('The reset email could not be sent from this server. Ask a Super Admin to set a new password for you in Users & Roles.', [], 500);
            }
        } else {
            Database::insert('wb_password_resets', $row); // counted for the limits; no link
        }
        Response::ok('If that address belongs to an active account, a reset link is on its way. It works once, for ' . self::MINUTES . ' minutes. Check your spam folder if it does not arrive.');
    }

    public function showReset(Request $request): void
    {
        $token = (string) ($_GET['token'] ?? '');
        View::render('auth/reset', ['title' => 'Choose a new password', 'token' => $token, 'valid' => self::find($token) !== null], 'auth');
    }

    public function reset(Request $request): void
    {
        $token = (string) ($_POST['token'] ?? '');
        $reset = self::find($token);
        if (!$reset) {
            Response::fail('This reset link has expired or has already been used. Please request a new one.');
        }
        $input = ['password' => (string) ($_POST['password'] ?? ''), 'password_confirmation' => (string) ($_POST['password_confirmation'] ?? '')];
        $v = Validator::make($input, ['password' => 'required|password|confirmed']);
        if ($v->fails()) {
            Response::fail('Please choose a stronger password.', $v->errors());
        }
        $uid = (int) $reset['user_id'];
        Database::update('wb_users', ['password_hash' => password_hash($input['password'], PASSWORD_DEFAULT)], $uid);
        Database::query('UPDATE wb_password_resets SET used_at = ?, token_hash = NULL WHERE id = ?', [now(), (int) $reset['id']]);
        Database::query('UPDATE wb_password_resets SET token_hash = NULL WHERE user_id = ? AND used_at IS NULL', [$uid]);
        // Earlier failed sign-ins for this account no longer lock it out.
        Database::query('DELETE FROM wb_login_attempts WHERE email = ? AND success = 0', [$reset['email']]);
        Activity::log('password.reset', 'user', $uid, null, $uid);
        Response::ok('Your password has been changed. You can sign in now.', ['redirect' => url('login')]);
    }

    /** The unused, unexpired reset for this token, belonging to an active user. */
    private static function find(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::fetch(
            "SELECT r.* FROM wb_password_resets r JOIN wb_users u ON u.id = r.user_id AND u.status = 'active'
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ?",
            [hash('sha256', $token), now()]
        );
    }

    private static function html(string $name, string $link): string
    {
        $n = htmlspecialchars($name, ENT_QUOTES);
        $l = htmlspecialchars($link, ENT_QUOTES);
        return "<p>Hello $n,</p><p>Someone asked to reset the password of your Channel Softech Website Builder account. "
            . "To choose a new password, open this link within " . self::MINUTES . " minutes:</p>"
            . "<p><a href=\"$l\" style=\"display:inline-block;padding:10px 18px;background:#2b2f8f;color:#fff;border-radius:6px;text-decoration:none\">Choose a new password</a></p>"
            . "<p style=\"font-size:13px;color:#555\">Or copy this address into your browser:<br>$l</p>"
            . "<p style=\"font-size:13px;color:#555\">If you did not ask for this, ignore this email; your password stays the same.</p>";
    }

    private static function text(string $name, string $link): string
    {
        return "Hello $name,\n\nSomeone asked to reset the password of your Channel Softech Website Builder account. "
            . "To choose a new password, open this link within " . self::MINUTES . " minutes:\n\n$link\n\nIf you did not ask for this, ignore this email; your password stays the same.\n";
    }
}
