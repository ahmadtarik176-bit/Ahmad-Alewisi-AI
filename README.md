# Ahmad Alewisi AI

Laravel 12 application for an independent, general-purpose AI assistant. The platform supports English and Arabic, guest and registered chat, private conversation histories, the Google Gemini API, a protected admin area, usage logs, and responsive dark/light chat UI.

The assistant is not a digital twin or representative of Eng. Ahmad Alewisi. It may disclose only that Eng. Ahmad Tarik Alewisi (المهندس أحمد طارق العويسي) created and developed the platform. The required `— Eng. Ahmad Alewisi` signature is appended by the backend response pipeline and appears once.

## Requirements

- PHP 8.2 or later with `curl`, `mbstring`, `openssl`, `pdo_mysql`, `xml`, and `zip` extensions.
- Composer 2.
- MySQL 8.0+ or MariaDB 10.6+.
- A server with PHP-FPM/Apache/Nginx and HTTPS for production.
- Google Gemini API key and API access for AI replies.
- SMTP credentials for password reset emails in production.

The interface uses local CSS and JavaScript in `public/`; a Node build is not required. The Laravel skeleton's Vite files are retained but are not needed for the shipped UI.

## Local installation

From this directory:

```sh
composer install
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell, replace `cp` with `Copy-Item .env.example .env`.

Create a MySQL database and a database user with access to it. Edit `.env` and set `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Keep `APP_DEBUG=false` outside local development. Do not commit `.env`.

Set `GEMINI_API_KEY` on the server environment or configure it later from the admin settings page. The key is never sent to a browser. If saved in the admin panel, it is encrypted at rest using Laravel's `APP_KEY`.

Run migrations and start the local server:

```sh
php artisan migrate
php artisan serve
```

Visit `http://127.0.0.1:8000`. Guests can use chat by default; registration can be enabled or disabled from the admin panel.

## Create the first administrator

Register a normal account from the website, then run this command using that account's email and display name:

```sh
php artisan app:create-admin admin@example.com "Platform Administrator"
```

The command prompts for a password (minimum 4 characters) without echoing it, hashes it, and promotes or creates the named account. Do not put an admin password in source control, shell history, or a seeder. Sign in at `/login`, then open `/admin`.

## Gemini configuration

In `.env`, set:

```dotenv
GEMINI_API_KEY=your_server_side_api_key
GEMINI_MODEL=gemini-3.8-flash
AI_MAX_TOKENS=1800
AI_CONTEXT_MESSAGES=20
AI_TEMPERATURE=0.7
```

Alternatively, sign into `/admin`, open **AI & website settings**, and save the Gemini key there. The model, system prompt, response token cap, temperature, context size, guest access, registration, AI enablement, and response signature can be adjusted in that screen. The context limit counts recent messages, not an exact provider token budget. The app sends only that configured recent window. Provider errors are logged server-side without logging the API key or prompt. Usage token counts are recorded when Gemini returns them.

## Mail and password reset

Configure Laravel's `MAIL_*` variables for your SMTP provider. Use `MAIL_MAILER=log` only for local development; reset links then appear in the application log. Production reset emails require a working mail transport.

## Run the application

For local development, `php artisan serve` is sufficient. Serve the `public/` directory as the web root; never expose the project root, `.env`, storage, or source files directly. The web server must route non-file requests to `public/index.php` and allow Laravel's `storage` and `bootstrap/cache` directories to be writable by the PHP process.

## Production deployment

1. Upload the project outside the publicly served directory; point the website document root at its `public/` folder.
2. Install PHP 8.2+ and required extensions, Composer dependencies, and MySQL. Run `composer install --no-dev --optimize-autoloader`.
3. Create the MySQL database and a restricted database user. Copy `.env.example` to `.env`; set production `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, database credentials, a generated `APP_KEY`, SMTP settings, and `GEMINI_API_KEY`.
4. Ensure `storage/` and `bootstrap/cache/` are writable by the PHP service. Configure HTTPS and secure cookies (`SESSION_SECURE_COOKIE=true`).
5. Run `php artisan migrate --force`, then create the administrator with `php artisan app:create-admin ...` via a secure server shell.
6. Configure mail and Gemini. Sign in, verify AI settings and access toggles, and submit a non-sensitive smoke-test message.
7. Run `php artisan optimize` after configuration. Clear/rebuild caches after environment changes with `php artisan optimize:clear` followed by `php artisan optimize`.
8. Back up MySQL and `APP_KEY` securely. Keep the key stable because admin-entered API credentials are encrypted with it.

### Apache note

Enable URL rewriting and point the `DocumentRoot` at `.../public`. The included Laravel `public/.htaccess` handles front-controller routing. Configure TLS in the hosting panel or web server.

### Nginx note

Set `root` to the application's `public` directory, use `try_files $uri $uri/ /index.php?$query_string`, and pass PHP requests to PHP-FPM. Deny access to dotfiles except ACME validation as appropriate.

## Security and data

- Laravel web middleware provides CSRF protection; inputs are validated and rendered through escaped Blade output.
- Passwords use Laravel's hashed cast / bcrypt-compatible hashing. Sessions are regenerated at login and invalidated at logout.
- Conversation reads and mutations verify owner identity. Guest data uses a random session token; a guest cannot select another session's conversation by ID.
- Admin pages use authentication plus an `is_admin` middleware check. AI secrets saved from the admin panel use Laravel encryption.
- Chat submissions are rate-limited (12 requests/minute per client key). Optional per-user daily limits can be assigned in the database.
- Do not submit sensitive personal information. Messages are stored in MySQL and the relevant context is sent to the configured AI provider.

## Troubleshooting

- **AI configuration message:** define `GEMINI_API_KEY` or save a key in `/admin`; confirm the server can reach the Gemini API and that the Google AI project has quota available.
- **500 after changing `.env`:** run `php artisan optimize:clear`; check `storage/logs/laravel.log` privately and verify permissions.
- **Database connection error:** confirm the MySQL service, database name, user grants, host, and port; then run `php artisan migrate --force`.
- **Reset email missing:** configure a production SMTP mailer. With `MAIL_MAILER=log`, inspect the application log locally.
- **Admin denied:** use `php artisan app:create-admin email name` and check the email matches the account used to sign in.
- **CSS/JS missing:** ensure the web root is the project's `public/` directory and that `public/css/app.css` and `public/js/app.js` are readable.

## Operational notes

## Account registration and Google sign-in

Run `php artisan migrate` after updating the project. Registration can be disabled again in Admin → Settings.

For Google sign-in, create a **Web application** OAuth client in [Google Cloud Console](https://console.cloud.google.com/auth/clients). Configure the consent screen and add your Google account as a test user if the app is in testing mode. Add this authorized redirect URI for local development:

`http://127.0.0.1:8000/auth/google/callback`

Add the following to the project's local `.env` using the OAuth client credentials:

```dotenv
GOOGLE_CLIENT_ID=your-client-id
GOOGLE_CLIENT_SECRET=your-client-secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
```

Run `php artisan config:clear`, then start the app with `php artisan serve` and open `http://127.0.0.1:8000`. The redirect URI must match the Google Console entry exactly. Keep the client secret in `.env` and out of source control.

An existing password account can connect Google from its profile after signing in. The app requires the Google email to match the profile email. Guest conversations in the current browser are moved to the account when the user signs in or registers.

This repository provides a functional Laravel application source tree. A production host, MySQL database, mail service, Gemini API key, TLS certificate, backups, and deployment-specific web server configuration must be supplied by the operator. No real credentials are included.
