# TimePlus — VPS Deployment (timeplus.inventoryos.xyz)

Quick runbook for the raw-VPS deployment. Full audit details live outside the repo.

## 1. Requirements

- Ubuntu 22.04/24.04, Apache (or nginx) + **PHP 8.2** + MariaDB/MySQL
- PHP extensions: `mysql curl mbstring gd xml zip intl`
- DNS A record: `timeplus.inventoryos.xyz -> VPS IP`
- **HTTPS is mandatory** — `includes/config.inc.php` sets the session cookie
  with `secure=true`; login silently loops on plain HTTP.

## 2. Setup steps

```bash
git clone https://github.com/sajidchowdhury/TimePlus.git /var/www/timeplus
cd /var/www/timeplus

# 1) Composer dependencies
composer update --no-interaction        # otphp constraint already widened for PHP 8.x

# 2) Secrets file (NOT in git)
cp includes/secrets.sample.php includes/secrets.php
nano includes/secrets.php               # DB, Gmail app password, SMS key

# 3) Database
mysql -u root -p < setup-mysql.sql      # use setup from ops bundle, or create
                                        # timeplus_db / timeplus_user manually
mysql -u root -p timeplus_db < osudlagb_TimePlus.sql   # dump from BlueHost

# 4) Permissions
chown -R www-data:www-data /var/www/timeplus
chmod -R ug+w /var/www/timeplus/classes/json   # product list cache is written here

# 5) Vhost + SSL (certbot) BEFORE first login
certbot --apache -d timeplus.inventoryos.xyz
```

## 3. Login flow (what to expect)

`login.php` -> password check -> OTP generated + emailed to the **user's own
email** from the `admin` table (fallback address configured in
`includes/secrets.php`) -> `login_success.php` OTP entry -> `home.php`.

Removed: the old hardcoded backdoor login in `LoginContr` — every user now
needs a real row in `admin` with a bcrypt `hash_pass`.

## 4. Smoke test

- [ ] Login page styled (DocumentRoot correct)
- [ ] OTP email arrives (tests Composer vendor/ + SMTP port 587)
- [ ] Dashboard loads with data (tests DB import)
- [ ] Add a product -> `classes/json/item.json` updates (tests write perms)
- [ ] Invoice PDF opens (tests mPDF + gd/mbstring)
- [ ] SMS features work (tests outbound HTTP + new API key)

## 5. Troubleshooting

| Symptom | Check |
|---|---|
| "Setup required" message | `includes/secrets.php` missing — see step 2 |
| "Database connection failed" | Real reason is in the PHP error log (`[TimePlus DB]` line) |
| Login loops silently | No HTTPS — run certbot; cookie `secure=true` |
| Blank page | `/var/log/apache2/error.log` |
| Composer fails | run `composer update` (not `install`) — lock predates PHP 8 constraint fix |
| OTP never arrives | outbound port 587 blocked; Gmail app password wrong; check spam |

## 6. Security notes

- `includes/secrets.php` is git-ignored — never commit it.
- Rotate anything that was ever pushed to this public repo before:
  DB password, Gmail app password, SMS API key.
- OTP for `SuperAdmin` accounts still bypasses OTP verification by design —
  review if that is intended.
