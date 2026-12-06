# Grabuild CRM — isolated application

This CRM lives only in `crm/` on branch `crm-staging`. It is separate from the existing public website, CMS, admin dashboard, client portal and their databases. Do not merge or deploy it over those systems.

## Implemented in this staging build

- Private admin login with hashed passwords, session regeneration, CSRF checks and multiple admin accounts.
- Lead database with niche-specific duplicate checking and pipeline statuses.
- Initial niches: Electricians, Roofers, Tree Surgeons and Dentists; admins can add more.
- CSV and XLSX import. Each workbook sheet is treated as a niche; source column values are retained with each imported lead. The uploaded original file is not modified.
- XLSX export grouped by niche, retaining the imported source column names/order where available and adding current CRM status/contact fields. This is a reconstructed workbook, not a byte-for-byte copy of the original file or its formatting.
- Manual one-recipient email sending through configured SMTP; per-message open pixel and tracked links.
- Email tracking dashboard for sent, open and click counts. Open tracking is approximate because image blocking and privacy protection can suppress or prefetch pixels.
- Day 3, Day 6 and Day 10 follow-up reminders after a tracked open. Reminders are dashboard tasks only; the CRM does not automatically send follow-up messages.
- Manual reply logging. Logging a reply cancels pending follow-ups. Interest, conversion, not-interested, bounce and unsubscribe statuses also stop follow-ups.
- Free Audit Manager for Technical SEO, On-Page SEO and Local SEO audits; private report upload/download and manual email delivery.
- Reports, niche settings and additional admin creation.

## Deployment boundary — required

1. Create a separate subdomain `crm.grabuild.com` and point its document root to this `crm/` directory (or deploy only the contents of this directory into the subdomain document root).
2. Confirm DNS and a valid SSL certificate. Do not enable CRM login or email sending over an invalid/self-signed certificate.
3. Create a brand-new MySQL database and database user in cPanel. Do not reuse any CMS, WordPress, website or client-portal database.
4. Import `database/schema.sql` into the new CRM database.
5. Copy `config.example.php` to `config.php` on the server and fill in the separate database and Grabuild SMTP credentials. Keep `config.php` out of Git.
6. Run `composer install --no-dev` in the CRM document root. PHP 8.1+, PDO MySQL, fileinfo and the PHP extensions required by PhpSpreadsheet must be enabled.
7. Ensure the private `storage` folder is writable by PHP and remains inaccessible over HTTP. The included access rules deny direct access to it.
8. Create the first owner account from a server terminal: `php bin/create-admin.php "Admin Name" admin@example.com`. Enter a unique password of at least 12 characters when prompted. Never send passwords in chat or commit them to Git.
9. Test login, one-recipient email, open/click tracking, XLSX import/export, audit upload and manual audit delivery with test addresses before real prospect outreach.

## SMTP behaviour and limits

- Emails are sent one recipient at a time, only after an admin presses Send.
- The sender must be the configured Grabuild SMTP account. SMTP host, port, username, password, encryption and From address are read from private `config.php`.
- Delivery status 'sent' means the SMTP server accepted the message; it does not prove inbox delivery. Bounce status is available in the data model but automatic bounce-webhook integration is not configured.
- Replies are entered manually by an admin. The CRM does not read an inbox or connect to Gmail/Outlook.
- No automatic campaign sending or automatic follow-up sending is enabled.

## Current release state

Code is committed to `crm-staging`, not deployed. No live database, SMTP credentials, DNS, SSL or cPanel configuration have been supplied or tested from this repository workflow. The existing CMS and main site have not been changed. The previous `Client HUNTING.xlsx` workbook has not been available in this build context; upload it to the CRM after deployment to import its actual sheets and rows.
