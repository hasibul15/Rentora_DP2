# Rentora

Plain PHP + MySQL rental platform based on the provided Figma design.

## Run locally

1. Copy `.env.example` to `.env` and set MySQL details.
2. Import the database: `mysql -u root -p < database/schema.sql`.
3. Create the first admin account by registering normally, then run `UPDATE users SET role='admin' WHERE email='your-email@example.com';`.
4. For XAMPP, copy this folder to `C:\xampp\htdocs\rentora`, then start Apache and MySQL.
5. Visit `http://localhost/rentora`.

## Manual KYC review

1. Import `database/schema.sql` for a new database. For an existing database, import `database/manual-kyc-update.sql` once in phpMyAdmin.
2. Add the admin email address to `.env`: `ADMIN_KYC_EMAIL=your-admin-email@example.com`.
3. KYC uploads are protected from direct access. Admins must review them from `admin/kyc-submissions.php`.
4. PHP's `mail()` function must be configured in XAMPP or on the live server before email notifications can be delivered. KYC submission and review still work if email delivery is not configured.

## Live providers

Set gateway and payout merchant credentials only in `.env`. The provider adapter methods are in `app/services.php`; credentials are never exposed to the browser.

Run `php cron/release-advances.php` hourly after bKash merchant disbursement access is live.
