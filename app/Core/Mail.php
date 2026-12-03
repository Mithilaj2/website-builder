<?php
declare(strict_types=1);

namespace App\Core;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Email sent by the builder itself (password reset links). Uses PHP mail() by default, which works on
 * cPanel out of the box. To send through SMTP instead, add to config/config.php:
 *   'mail' => ['from' => 'builder@yourdomain.com', 'from_name' => 'Website Builder',
 *              'smtp' => ['host' => 'mail.yourdomain.com', 'port' => 587, 'encryption' => 'tls', 'username' => '…', 'password' => '…']],
 */
final class Mail
{
    /** @throws \RuntimeException when the message cannot be handed over */
    public static function send(string $to, string $subject, string $html, string $text): void
    {
        $cfg = (array) Config::get('mail', []);
        $m = new PHPMailer(true);
        $m->CharSet = 'UTF-8';
        $smtp = (array) ($cfg['smtp'] ?? []);
        if (($smtp['host'] ?? '') !== '') {
            $m->isSMTP();
            $m->Host = (string) $smtp['host'];
            $m->Port = (int) ($smtp['port'] ?? 587);
            $enc = (string) ($smtp['encryption'] ?? 'tls');
            $m->SMTPSecure = $enc === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($enc === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
            $m->SMTPAutoTLS = $enc !== 'none';
            if (($smtp['username'] ?? '') !== '') {
                $m->SMTPAuth = true;
                $m->Username = (string) $smtp['username'];
                $m->Password = (string) ($smtp['password'] ?? '');
            }
            $m->Timeout = 15;
        } else {
            $m->isMail();
        }
        $from = (string) ($cfg['from'] ?? '');
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $host = preg_replace('/^www\./', '', strtolower((string) parse_url((string) Config::get('app.base_url', ''), PHP_URL_HOST)));
            $from = $host && str_contains($host, '.') && !filter_var($host, FILTER_VALIDATE_IP) ? "no-reply@$host" : 'no-reply@localhost.localdomain';
        }
        try {
            $m->setFrom($from, (string) ($cfg['from_name'] ?? 'Website Builder'));
            $m->addAddress($to);
            $m->Subject = $subject;
            $m->isHTML(true);
            $m->Body = $html;
            $m->AltBody = $text;
            $m->send();
        } catch (\Throwable $e) {
            throw new \RuntimeException('Email could not be sent: ' . $e->getMessage());
        }
    }
}
