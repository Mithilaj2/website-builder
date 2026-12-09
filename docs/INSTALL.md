# Installing the builder on cPanel

These steps install the Channel Softech Website Builder itself (not a client website; client sites get their own installer in Phase 6).

## Requirements

- PHP 8.1 or newer (tested up to PHP 8.5), with these extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `openssl`, `sodium`
  - In cPanel, open **Select PHP Version** (or **MultiPHP Manager**) to choose the version and enable extensions.
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` (standard on cPanel)

## 1. Create the database

1. Open **cPanel → MySQL® Databases**.
2. Create a database, e.g. `wbmaster`. cPanel names it `<cpaneluser>_wbmaster`.
3. Create a user with a strong password, e.g. `<cpaneluser>_wb`.
4. Add the user to the database with **ALL PRIVILEGES**.

## 2. Upload the files

Choose **one** of these two layouts.

**A. Subdomain pointed at `public/` (recommended)**
1. Create a subdomain, e.g. `builder.channelsoftech.com`.
2. Upload the whole project to a folder *outside* `public_html`, e.g. `/home/<user>/website-builder/`.
3. Set the subdomain's document root to `/home/<user>/website-builder/public`.

Tip: upload the project as one ZIP and extract it in **File Manager** (it has about 13,000 files and is about 250 MB, mostly template photos; if the upload stalls, upload `templates/` as one ZIP per category, or use FTP). The `tests/` and `tools/` folders are only for development and can be left out.

**B. Inside `public_html`**
1. Upload the whole project to `public_html/` or a subfolder such as `public_html/builder/`.
2. The project-root `.htaccess` routes every request into `public/`. The `app/`, `config/`, `storage/`, `database/` and `templates/` folders cannot be opened from a browser.

## 3. Folder permissions

These must be writable by PHP (755 for folders is usually enough on cPanel):
`config/`, `storage/` (and its subfolders), `public/uploads/`, `templates/`, `generated_websites/`

## 4. Run setup

1. Open `https://your-builder-address/setup.php`.
2. Check that every requirement shows **OK**.
3. Enter the database details, then the first Super Admin (the email is pre-filled with `info@channelsoftech.com`).
4. Click **Install**. Setup creates the tables, adds the 10 categories, creates the Super Admin, and writes `config/config.php`.
5. **Delete `public/setup.php`** from the server. (It also locks itself, but removing it is safer.)

## 5. Sign in and register the bundled templates

1. Open the builder address and sign in. Use **Users & Roles** to add team members.
2. Go to **Templates → Scan folders**. The 100 bundled templates (10 per category) are listed with their validation result.
3. Leave **Activate them as well** ticked and click **Register all 100**. Each template's picture (`preview.jpg` in its folder) is added as it is registered. Each template is registered and activated in turn, with a progress bar; it takes under a minute. (You can still register one template at a time with its own **Register** button, and activate it later from its page.)

## 6. QA access to generated websites

Generated websites are real, standalone sites in `generated_websites/`. On the builder server they are password-protected for the team.

1. Open **Settings** (Super Admin). The QA username is `qa`; the password is shown there and can be regenerated.
2. **Layout B** (project inside `public_html`): nothing else to do. Generated sites open at `https://your-builder-address/generated_websites/site_…/`.
3. **Layout A** (document root = `public/`): create a subdomain (e.g. `qa.builder.yourdomain.com`) whose document root is the `generated_websites` folder, then enter its address under **Settings → Generated websites URL**.

The generator's website checks use this address and password. If the address cannot be reached, generation still completes: the pages are checked by rendering instead, and the log says so.

**PHP code cache:** if your PHP is configured with `opcache.validate_timestamps=0`, restart PHP (cPanel → MultiPHP Manager / PHP-FPM) after regenerating a website, or set the value to 1.

## Website admin (each generated website)

Each website has its own admin at `<website address>/admin`. In the builder, open the website → **Review & generate** → **Website admin** → **Create owner login**, and give the client the address, email and one-time password shown there. The client can add more administrators and change their own password.

For enquiry emails, the client (or you) should set **Settings → Email → SMTP** in the website admin, with a mailbox on the client's domain (cPanel → Email Accounts → Connect Devices shows the SMTP server and port).

## Making a generated website public

Generated websites on the builder server ask for the QA username and password, so only your team sees them. Never give that login to a client: it is the same for every website.

**To let a client (or anyone) open one website:**
1. Open the website, go to **Review & generate**, and find **Who can open the website**.
2. Choose **Everyone with the link** and click **Save**.
3. Copy the link, or send it on WhatsApp. It opens with no password.

**What stays protected:** all other websites keep asking for the password.

**Search engines:** public websites are still kept out of Google unless you tick **Let Google and other search engines list it**. Only tick it when this is the client's real, finished website and it will stay on this server.

**Back to team only:** choose **Team only** and save. Archiving a website also takes it off.

**Hosting:** this changes nothing inside the website. An exported website installed on the client's own hosting is public anyway, with no QA password.

## Sharing designs with a client

When a client asks to see what you offer, send them a link instead of a builder login.

1. Go to **Templates → Share with client**, or **Shared designs → Share with client**.
2. Fill in the link's settings:
   - **Designs to show:** one category, such as Tours and Travel (10 designs), or all categories.
   - **Client:** optional. Links the link to an existing client.
   - **Title:** what the client sees, such as "Travel website designs for Sunrise Tours".
   - **Link works for:** 7, 30 or 90 days, or no end date.
   - **Client can choose designs:** whether the client can send you the designs they like.
3. Click **Create link**, then **Copy**, **Send on WhatsApp** or **Email** it.

**What the client sees:**
- The client opens the link without logging in and sees the designs of that category, with pictures.
- **Live demo** opens the full demo website of a design, so they can click through all its pages.
- **I like this one** sends you their name, mobile number and a note. They can choose more than one design.

**What you see:** each choice appears under **Shared designs → Designs clients chose**. It is also emailed to whoever created the link, if the builder can send email, and recorded in the Activity Log.

**What the link can't reach:** the link shows active templates only, and nothing else from the builder: no clients, websites or settings. Demo forms send nothing.

**Switching a link off:** click the switch-off button. Expired and switched-off links show "This link has expired".

## Delivering a website to a client

Website → **Export & deploy** → *Full package* → download the ZIP. Give the client the ZIP and the **installation key** shown next to it; the steps are in the package's `INSTALLATION.md`:
1. extract the ZIP in `public_html`
2. create a database in cPanel
3. open `/install.php`

Later code fixes go out as an *Update package*.

Builder updates: after uploading a new version of the builder, open any builder page once. Database changes (`database/migrations/`) are applied automatically.

## Online payments (each generated website)

The website owner sets payments up in the website admin → **Payments → Settings**. See `docs/PROGRESS.md` → "Sandbox verification checklist". Requirements:
- **HTTPS** before live payments (cPanel → SSL/TLS Status → Run AutoSSL)
- the PHP **curl** and **sodium** extensions (both standard on cPanel)

## Troubleshooting

| Symptom | Fix |
|---|---|
| Pages other than the dashboard show 404 | `mod_rewrite` is off or `.htaccess` files were not uploaded (they are hidden files, so enable "show hidden files" in File Manager or your FTP client) |
| "Setup is locked" | Already installed. To reinstall, delete `config/config.php` and `storage/setup.lock` |
| Upload errors for large ZIPs | Raise `upload_max_filesize` and `post_max_size` in **MultiPHP INI Editor** (e.g. 128M) |
| Website admin shows "Too many failed attempts" | Wait 15 minutes, or in the builder use **Website admin → set new password** for that email, which also clears the lock |
| Enquiry emails not arriving | Website admin → Settings → Email: set up SMTP and use **Send test email**. Failures are logged in the website's `storage/logs/` |
| A payment shows "Pending" | The bank or UPI app has not confirmed yet. The receipt page re-checks by itself; in the admin use **Payments → View → Re-check with gateway**. Setting up the gateway's webhook confirms such payments automatically |
| Forgot the builder password | Use **Forgot your password?** on the sign-in page: a reset link is emailed, valid once for one hour. If the server cannot send email, another Super Admin can set a new password in **Users & Roles**. To send through SMTP instead of PHP `mail()`, add the `mail` block shown in `config/config.example.php` |
| Disk space running low | **Settings → Disk space** shows what the builder's backups, export packages and temporary files use, and removes leftovers: code backups of deleted websites, snapshots older than 90 days, export packages older than 30 days and old temporary files. The generator already keeps only the last 3 code backups of each website |
| Website generation failed at "Run website checks" with "Function curl_close() is deprecated", or image uploads give a server error | The builder is older than this fix for PHP 8.5. Upload the current version, then use **Retry** on the website's failed generation |
| Signed out when switching a browser to phone view | Builder sign-ins are tied to the browser, and a phone preset in the browser's device toolbar changes it. Use **Responsive** in the device toolbar, or make the window narrow |
| Errors after setup | Check `storage/logs/app-YYYY-MM-DD.log`. For temporary debugging only, set `'debug' => true` in `config/config.php` |

## Local development

```bash
php -S 127.0.0.1:8080 -t public tools/dev-router.php
php -S 127.0.0.1:8082 -t generated_websites tools/dev-sites-router.php   # serves generated websites
php tests/phase1_http_test.php http://127.0.0.1:8080 info@channelsoftech.com 'YourPassword'
php tests/phase2_http_test.php http://127.0.0.1:8080 info@channelsoftech.com 'YourPassword'
php tests/phase3_http_test.php http://127.0.0.1:8080 info@channelsoftech.com 'YourPassword' http://127.0.0.1:8082 "$(pwd)"

# Phase 4 (website admin) needs a generated website (here #2) and a local SMTP server that saves emails to files:
pip install aiosmtpd && python3 tools/mailsink.py /tmp/mailsink &
php tests/phase4_http_test.php http://127.0.0.1:8080 info@channelsoftech.com 'YourPassword' 2 /tmp/mailsink 127.0.0.1:2525 "mysql:host=127.0.0.1;dbname=DBNAME|DBUSER|DBPASS"
```

The last argument is optional. It lets the test clear its own login attempts and test accounts, so it can be re-run within the 15-minute lockout window.

Phase 6 (export and install on separate hosting; needs an empty web folder and a database user that cannot reach the builder database):

```bash
php tests/phase6_http_test.php http://127.0.0.1:8080 info@channelsoftech.com 'YourPassword' 2 http://client-host/ /path/to/client/public_html client_db client_user 'client_pass' site_ www-data
# PHP's built-in server can stand in for the client host (applies the same .htaccess protections):
php -S 127.0.0.1:8084 -t /tmp/client tools/site-builtin-router.php
```

Phase 5 (payments) runs against a local imitation of the gateways. Add `'payment_emulator' => 'http://127.0.0.1:8090'` to `config/config.php` (developers only, never on the live builder), regenerate the website, then:

```bash
php -S 127.0.0.1:8090 tools/payment-emulator.php &
php tests/phase5_http_test.php http://127.0.0.1:8080 info@channelsoftech.com 'YourPassword' 2 http://127.0.0.1:8090 /tmp/mailsink "mysql:host=127.0.0.1;dbname=DBNAME|DBUSER|DBPASS"
```
