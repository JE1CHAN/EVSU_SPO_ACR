# EVSU-OC SPO Accomplishment Report Monitoring System

## Setup Instructions
1. Extract `evsu_spo_acr` into your local server directory (`C:\xampp\htdocs\` for XAMPP or `C:\laragon\www\` for Laragon).
2. Open a terminal inside the `evsu_spo_acr` folder and install dependencies:
   ```bash
   composer install
   ```
   *(Or run `composer require phpoffice/phpspreadsheet dompdf/dompdf`)*
   Ensure PHP's `gd` and `zip` extensions are enabled in `php.ini` before installing. Restart Apache after changing PHP extensions.
3. Start **Apache** and **MySQL**, open **phpMyAdmin** (`http://localhost/phpmyadmin`), and import `database.sql`.
4. Open `http://localhost/evsu_spo_acr/` in your browser.

## Submission Audit Trail
The admin monitoring dashboard provides a History view for each member and quarter. It records submission creation, edits, and deletion, including the actor, timestamp, and before/after values.

For an existing database, run `migration_submission_audit.sql` in phpMyAdmin. Fresh imports of `database.sql` create the audit table automatically. The history starts from the migration; existing submissions are not backfilled.

## Demo Accounts (Password for all: `password123`)
- **SPO Adviser (Admin):** `adviser@evsu.edu.ph`
- **Editor-in-Chief / Editorial Board (Admin):** `eic@evsu.edu.ph`
- **Associate Editor / Editorial Board (Admin):** `assoc.ed@evsu.edu.ph`
- **Section Editor / Editorial Board (Member - Writers Dept):** `angela.writers@evsu.edu.ph`
- **Layout Artist (Member - Creatives Dept):** `carlo.creatives@evsu.edu.ph`
- **Photojournalist (Member - Media Dept):** `bianca.media@evsu.edu.ph`

If you already imported an earlier version of `database.sql`, update the demo account hashes in phpMyAdmin (select the `evsu_spo_acr` database, open the SQL tab, and run):
```sql
UPDATE users
SET password_hash = '$2y$10$b0JYhqyV8YPlMB/qqlT.CuwBBkgG..r4LTexA8TVto.7nHmLitECq'
WHERE email IN (
    'adviser@evsu.edu.ph',
    'eic@evsu.edu.ph',
    'assoc.ed@evsu.edu.ph',
    'angela.writers@evsu.edu.ph',
    'carlo.creatives@evsu.edu.ph',
    'bianca.media@evsu.edu.ph',
    'jhondhave.opsimar@evsu.edu.ph'
);
```
