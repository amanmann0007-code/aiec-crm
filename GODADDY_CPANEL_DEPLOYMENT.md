# Deploy MMSEI CRM to GoDaddy cPanel

This project is Laravel 8 and the GitHub working branch is `MMSEI`. The database has already been imported to GoDaddy; do not create a fresh database or run `migrate:fresh`.

## 1. Prepare cPanel and PHP

In GoDaddy, open **My Products → Web Hosting → Manage → Settings** and enable SSH. GoDaddy's [SSH setup guide](https://www.godaddy.com/help/enable-ssh-for-my-web-hosting-cpanel-account-16102) has the current account steps.

In cPanel, open **Software → Select PHP Version** and select a PHP version supported by the account and the locked Composer dependencies. Enable the extensions Composer reports as missing; this app needs the normal Laravel extensions including PDO MySQL, OpenSSL, Mbstring, Fileinfo, JSON, XML, cURL, and BCMath. GoDaddy's [PHP version guide](https://www.godaddy.com/help/view-or-change-the-php-version-for-my-web-hosting-cpanel-16090) and [PHP module guide](https://www.godaddy.com/help/enable-custom-php-modules-12036) explain these settings.

Use cPanel Terminal or SSH and verify the command-line PHP version too:

```sh
php -v
composer --version
git --version
```

The PHP CLI used for Artisan and Composer should match the PHP version selected for the domain. If `php` points to another version, use the GoDaddy-provided PHP binary for that version.

## 2. Clone the GitHub branch outside the web root

Keep the full Laravel project outside `public_html`, for example:

```sh
mkdir -p "$HOME/apps"
git clone --single-branch --branch MMSEI https://github.com/amanmann0007-code/aiec-crm.git "$HOME/apps/mmsei-crm"
cd "$HOME/apps/mmsei-crm"
```

If the GitHub repository is private, configure a read-only GitHub deploy key for cPanel rather than putting a GitHub password or token into the clone URL. cPanel documents this in its [private-repository access guide](https://docs.cpanel.net/knowledge-base/web-services/guide-to-git-set-up-access-to-private-repositories/).

This repository currently contains tracked `vendor/` files even though `.gitignore` excludes that path. Run Composer on GoDaddy so the dependencies match its PHP platform and the committed `composer.lock`:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
```

Do not run `composer update` on the server; deploy the versions in `composer.lock`.

## 3. Point the domain at Laravel's `public` directory

In cPanel **Domains**, set the domain's document root to:

```text
/home/CPANEL_USERNAME/apps/mmsei-crm/public
```

Replace `CPANEL_USERNAME` with the account's actual home-directory name. Laravel's `public/index.php` must be the entry point. Never point the domain at the project root or copy `.env`, `app`, `vendor`, or other Laravel root files into `public_html`. Laravel's [deployment guide](https://laravel.com/docs/8.x/deployment) and [directory guide](https://laravel.com/docs/8.x/structure) describe this layout.

If this GoDaddy plan will not let you change the domain document root, keep the Laravel application under `$HOME/apps/mmsei-crm`, put only the contents of its `public/` directory in `public_html`, and update the two relative paths at the top of `public_html/index.php` to point to:

```text
/home/CPANEL_USERNAME/apps/mmsei-crm/vendor/autoload.php
/home/CPANEL_USERNAME/apps/mmsei-crm/bootstrap/app.php
```

Do not change the rest of the front controller. Confirm that `public/.htaccess` is also present in the actual document root so Laravel routes are rewritten correctly.

For this fallback layout, the public uploads link must be in `public_html/storage`. If symlinks are allowed, create it with `ln -s "$HOME/apps/mmsei-crm/storage/app/public" "$HOME/public_html/storage"`; do not leave the link only under the app's `public/` directory.

## 4. Configure the production environment

Create the environment file in the Laravel project root, never in the public web root:

```sh
cd "$HOME/apps/mmsei-crm"
cp .env.example .env
nano .env
```

Set these values using the database details shown in GoDaddy cPanel:

```dotenv
APP_NAME="Maan MSEI CRM"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR_DOMAIN

DB_CONNECTION=mysql
DB_HOST=HOST_SHOWN_BY_GODADDY
DB_PORT=3306
DB_DATABASE=GODADDY_DATABASE_NAME
DB_USERNAME=GODADDY_DATABASE_USER
DB_PASSWORD=NEW_DATABASE_PASSWORD

FILESYSTEM_DRIVER=local
```

Use the database host cPanel displays; do not assume it is the old provider's host. GoDaddy database names and users may include a cPanel account prefix.

**Preserve the existing production `APP_KEY`.** Copy it securely from the old server into the new `.env`; do not run `php artisan key:generate` for this migration. The CRM uses the app key to verify issued certificate signatures, and changing it makes existing certificates fail verification. Do not paste the key or database password into GitHub or chat.

Configure mail and any integrations using their production values if the app needs them. Keep `APP_DEBUG=false` on the public site.

### Registration confirmation email and WhatsApp

The public customer-entry form sends its confirmation email through the Gmail API over HTTPS. In the server-side .env, set:

    GOOGLE_GMAIL_CLIENT_ID=YOUR_OAUTH_CLIENT_ID
    GOOGLE_GMAIL_CLIENT_SECRET=YOUR_OAUTH_CLIENT_SECRET
    GOOGLE_GMAIL_REFRESH_TOKEN=YOUR_OFFLINE_REFRESH_TOKEN
    GOOGLE_GMAIL_SENDER_EMAIL=maanmsei@gmail.com

Enable the Gmail API in Google Cloud and authorize the sending mailbox with the https://www.googleapis.com/auth/gmail.send scope and offline access. The sender email must be the authorized Gmail account or a configured Gmail send-as alias. Keep the OAuth client secret and refresh token only in the server-side .env. A Google API key alone cannot send as a Gmail mailbox. If the OAuth consent screen is External and remains in Testing, Google's refresh token for Gmail scopes expires after seven days; publish the consent app for ongoing operation or reauthorize when needed. The form also offers a separate WhatsApp opt-in; the Cloud API message is sent only when the person checks it and enters a phone number in international format, such as +91...

In WhatsApp Manager, create and get approval for a Utility template named registration_confirmation, language en_US, with one body variable:

    Hi {{1}}, you have successfully registered with Maan Multi Skill Education Institute. Thank you for choosing us. Our team will complete your final registration shortly.

Then set these values in the GoDaddy .env. Use a fresh access token with WhatsApp Business Messaging permission; never commit it to GitHub:

    WHATSAPP_ENABLED=true
    WHATSAPP_PHONE_NUMBER_ID=YOUR_SENDER_PHONE_NUMBER_ID
    WHATSAPP_ACCESS_TOKEN=YOUR_FRESH_ACCESS_TOKEN
    WHATSAPP_GRAPH_API_VERSION=v27.0
    WHATSAPP_REGISTRATION_TEMPLATE=registration_confirmation
    WHATSAPP_TEMPLATE_LANGUAGE=en_US

The sender phone number ID is used by the /messages endpoint. A test sender may message only recipients added to the Meta app's allowed test recipients. Once the template is approved and the test recipient is allowed, submit the public form with the WhatsApp checkbox selected, an international-format phone number, and an email address. If a channel fails, registration remains saved; inspect storage/logs/laravel.log.

## 5. Check database schema and migrate only pending migrations

First take a GoDaddy database backup from cPanel/phpMyAdmin. Then, from the Laravel project root:

```sh
php artisan config:clear
php artisan migrate:status
```

Review the status against the imported database. If the imported database is current and no migrations are pending, do not run anything else. If migrations are pending and the backup is complete, apply them with:

```sh
php artisan migrate --force
```

Never use `migrate:fresh`, `migrate:refresh`, or a seeder that truncates production tables for this migration.

## 6. Set writable directories and public uploads

Laravel must be able to write to `storage/` and `bootstrap/cache/`. Adjust permissions through cPanel File Manager so the account's PHP process can write there; do not set the whole application to `777`.

The CRM stores uploaded customer documents on Laravel's public disk. Once the domain points to the project's `public/` directory, run:

```sh
php artisan storage:link
```

If cPanel blocks symbolic links, ask GoDaddy whether symlinks are enabled for the account before copying upload files into a public path.

## 7. Clear caches and verify

```sh
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan route:list
```

Test the login page, customer list, public customer-entry form, document uploads, fee receipt, and certificate verification page over HTTPS. For a 500 error, inspect `storage/logs/laravel.log` and the cPanel error log; keep `APP_DEBUG=false`.

The app schedules follow-up reminders every ten minutes. Add a cPanel cron job to run Laravel's scheduler once per minute, using the PHP CLI binary that matches the domain's PHP version:

```cron
* * * * * /PATH/TO/GO_DADDY_PHP /home/CPANEL_USERNAME/apps/mmsei-crm/artisan schedule:run >/dev/null 2>&1
```

Find the correct PHP CLI path with GoDaddy/cPanel support or `which php` after SSH login.

## Troubleshoot: Apache `AH01276` directory index error

If the Apache error log says it cannot serve `/home/ACCOUNT/public_html/crm.maanmsei.com/` because no `DirectoryIndex` was found, Apache is serving that folder as the website root but does not see an `index.php` or other default page there. This is a document-root/layout issue; it occurs before Laravel or the database is reached.

Check the deployed files in cPanel File Manager:

- If Laravel is in `/home/ACCOUNT/apps/mmsei-crm`, its entry point should be `/home/ACCOUNT/apps/mmsei-crm/public/index.php`. In cPanel **Domains**, change the domain's document root to `/home/ACCOUNT/apps/mmsei-crm/public` if the plan allows it.
- If the domain root must stay `/home/ACCOUNT/public_html/crm.maanmsei.com`, put the *contents* of the Laravel project's `public/` directory there. The root should then contain `index.php` and `.htaccess`. Edit that `index.php` so its autoloader and bootstrap paths point to `/home/ACCOUNT/apps/mmsei-crm/vendor/autoload.php` and `/home/ACCOUNT/apps/mmsei-crm/bootstrap/app.php`, respectively. Do not copy the whole Laravel project into a publicly served folder.

Use the actual cPanel account name instead of `ACCOUNT`. Confirm the files are present and readable by the hosting account, then reload the site. If the error changes to a Laravel 500 page, check `storage/logs/laravel.log` and the cPanel PHP error log; that is a later-stage Laravel issue. Do not enable directory listing to hide this error.

## 8. Deploy later GitHub updates

The local `MMSEI` branch already tracks `origin/MMSEI`. After pushing reviewed code changes from your computer, update the GoDaddy checkout over SSH:

```sh
cd "$HOME/apps/mmsei-crm"
git pull --ff-only origin MMSEI
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
```

Back up the database before deploying migrations. Do not overwrite the server's `.env` during code updates.
