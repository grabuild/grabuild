# Grabuild CRM — isolated staging module

This folder is a separate application. It does not replace or edit the existing CMS, public website, `admin/`, `control/`, or their databases.

## Deployment boundary
- Intended subdomain: `https://crm.grabuild.com`
- Set the subdomain document root to this `crm/` folder (or deploy this folder alone into the subdomain document root).
- Do not add this folder to the main website's cPanel deployment task.
- Create a brand-new MySQL database and database user for CRM. Do not reuse any CMS, WordPress, or client-portal database.
- Keep `config.php`, uploads, and vendor files private. Never commit SMTP passwords or database credentials.

## Initial setup
1. Create the separate CRM MySQL database and user in cPanel.
2. Import `database/schema.sql` into that database.
3. Copy `config.example.php` to `config.php` and enter the new database details and Grabuild SMTP settings.
4. Run `composer install --no-dev` in this folder to install PHPMailer and PhpSpreadsheet.
5. Create the first administrator using a one-time PHP CLI command that hashes a password with `password_hash()`; do not store a plain-text password.
6. Confirm HTTPS works on the subdomain before enabling login or sending email.

## Workflow and rules
- Lead records remain separated by niche; initial niches are Electricians, Roofers, Tree Surgeons and Dentists. Admins can add more.
- Duplicate checking is scoped to niche, so the same business can exist in different niche sheets.
- Outreach is manually sent from the dashboard through Grabuild SMTP. No automatic bulk send or automatic follow-up send.
- Open and click events are tracked using per-message tokens. Email opens are estimates because privacy features and image blocking can affect them.
- Replies are marked and handled in the dashboard by an admin; no mailbox password or external mail access is required.
- Follow-up schedule: Day 3, Day 6 and Day 10 after an opened email with no reply. Stop reminders on reply, interest, unsubscribe or bounce.
- Import/export must retain the user's original workbook columns and niche sheets. XLSX support uses PhpSpreadsheet; CSV is supported as a fallback.
- Audit reports are uploaded by an admin and sent manually to the lead. Keep files in private storage, not a public uploads directory.

## Current milestone
This is the isolated CRM foundation and data model. It is not deployed and is not connected to SMTP or a live database yet. The subdomain, SSL, database, and private credentials must be configured in cPanel before production use.
