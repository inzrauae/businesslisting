# Deploying Trilink Holdings (GitHub + cPanel Terminal)

The code lives on GitHub. The server copies it from GitHub with `git`, and two scripts do the rest:

| Script (run in cPanel → Terminal) | When |
|---|---|
| `bash deploy/server-setup.sh` | once, the first time |
| `bash deploy/update.sh` | every time you push changes to GitHub |

Passwords are **never** in GitHub. They live only in the `.env` file on the server.

In the commands below, `~` means your cPanel home folder (for example `/home/businesslisting`).

---

## Part A: on your computer (once)

The project is already linked to `https://github.com/inzrauae/businesslisting`. Send the code to GitHub:

```
cd "C:\Users\inzra\OneDrive\Documents\pos saas\businesslisting"
git add -A
git commit -m "Trilink website"
git push origin main
```

> **Make the repository private** (GitHub → the repo → Settings → General → Danger Zone → Change visibility → Private). Then only your server can download it, using the deploy key from step B4.

## Part B: on cPanel (once)

### B1. PHP version
**cPanel → Select PHP Version** (or **MultiPHP Manager**): choose **PHP 8.2 or 8.3** for trilink.lk.
Under **Extensions** tick: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `curl`, `zip`, `exif`.

### B2. Database
**cPanel → MySQL Databases**: database `businesslisting_db`, user `businesslisting_user`, **Add user to database → ALL PRIVILEGES → Make Changes**.

### B3. Email mailbox
**cPanel → Email Accounts → Create**: `noreply@trilink.lk` with a strong password. Keep the password for step B9.

### B4. Let the server read GitHub (only if the repo is private)
Open **cPanel → Terminal** and run:

```
ssh-keygen -t ed25519 -N "" -f ~/.ssh/github_trilink
printf 'Host github.com\n  HostName ssh.github.com\n  Port 443\n  User git\n  IdentityFile ~/.ssh/github_trilink\n' >> ~/.ssh/config
chmod 600 ~/.ssh/config
cat ~/.ssh/github_trilink.pub
```

Copy the line that starts with `ssh-ed25519`. On GitHub: the repo → **Settings → Deploy keys → Add deploy key**, paste it, title `cPanel`, leave "Allow write access" **off**, **Add key**.

Test it (type `yes` if asked):
```
ssh -T git@github.com
```
It should say "You've successfully authenticated".

### B5. Download the code and set it up
```
cd ~
git clone git@github.com:inzrauae/businesslisting.git trilink-app
cd ~/trilink-app/backend
bash deploy/server-setup.sh
```
(If the repo is still public, you can skip B4 and use `https://github.com/inzrauae/businesslisting.git` instead.)

The script asks for:
- the database name, user and password from B2,
- the admin email,
- your email for new-ad alerts.

It then installs the packages, creates the tables, categories, districts, packages and admin account, and prints:
- the **admin password** (write it down),
- the **cron line** for step B8.

### B6. Point trilink.lk to the site
Choose **one**:

- **Option A:** go to **cPanel → Domains → trilink.lk → Manage** and set **Document Root** to `trilink-app/backend/public`.
- **Option B:** if trilink.lk is the main domain and the root can't be changed, run this in Terminal:
  ```
  cd ~
  mv public_html public_html_old
  ln -s ~/trilink-app/backend/public ~/public_html
  ```
  `public_html_old` keeps whatever was there before.

### B7. HTTPS
**cPanel → SSL/TLS Status → Run AutoSSL**. Wait until `trilink.lk` and `www.trilink.lk` have a green padlock.

The site sends every visitor to `https://trilink.lk`. Until the certificate is ready, the site won't open. To open it before then, use the HTTPS check in Troubleshooting.

### B8. Cron job (needed)
Go to **cPanel → Cron Jobs → Add New Cron Job**:
- **Common Settings:** Once Per Minute (`* * * * *`).
- **Command:** the line the setup script printed. It looks like:
  ```
  /usr/local/bin/php /home/businesslisting/trilink-app/backend/artisan schedule:run >> /dev/null 2>&1
  ```

The cron job:
- ends ads when their package runs out,
- sends "your ad ends soon" emails,
- sends queued emails,
- cleans up old login codes.

### B9. Email password
```
nano ~/trilink-app/backend/.env
```
Set `MAIL_PASSWORD="the mailbox password from B3"`. Save with **Ctrl+O**, **Enter**, then exit with **Ctrl+X**. Then:
```
cd ~/trilink-app/backend && php artisan optimize
```
Then **cPanel → Email Deliverability**: if trilink.lk shows problems, click **Repair** (SPF/DKIM). Otherwise emails land in Spam.

### B10. Check it
1. Open `https://trilink.lk`.
2. Open `https://trilink.lk/admin`, log in, and go to **Settings**. Check the phone, WhatsApp, hours and Facebook link, and add your **bank details**.
3. Log in on the website with your own email. The code should arrive within a minute.
4. Post a test ad, then approve it in **Admin → Ads**.

### B11. Google
1. In **Google Search Console** → **URL prefix** → `https://trilink.lk/` → **HTML tag**, click **Verify**. The tag is already in the site.
2. Under **Sitemaps**, submit `https://trilink.lk/sitemap.xml`.
3. Optional: in **Bing Webmaster Tools**, choose "Import from Google Search Console". Bing also feeds ChatGPT search and Copilot.

---

## Part C: sending an update (every time)

**1. On your computer**, after making and testing changes:
```
cd "C:\Users\inzra\OneDrive\Documents\pos saas\businesslisting\backend"
php artisan test
cd ..
git add -A
git commit -m "Describe the change"
git push origin main
```

**2. In cPanel → Terminal:**
```
cd ~/trilink-app/backend && bash deploy/update.sh
```

The update script:
- downloads the new code,
- shows a short "back soon" page to visitors while it works,
- installs packages, applies database changes and refreshes caches,
- puts the site back up.

It keeps your `.env`, the database and all uploaded photos.

If something goes wrong, the site comes back up anyway, and the error is shown in Terminal.

**Undo a bad update:**
```
cd ~/trilink-app && git log --oneline -5          # find the last good version, e.g. a1b2c3d
git reset --hard a1b2c3d && cd backend && bash deploy/update.sh --force
```
Afterwards, fix the problem on your computer and push again. The next `git pull` brings the server back in line.

> Never edit code files directly on the server: the next update would refuse to run, or would overwrite your edits. Only `.env` is meant to be edited there.

---

## Everyday admin work

- **Ads → Waiting for review:** open each ad, check it, then **Approve** or **Reject**. The seller gets an email.
- **Paid packages:** when the seller pays, go to **Payments** (or open the ad) and click **Mark paid** with the slip reference. Leave "publish" ticked to put the ad live in one step.
- **Users:** give the **Verified** badge to sellers you've checked; block abusive accounts.
- **Messages:** contact-form messages and reports from buyers.

## Switching to SMS later

When you have an SMS account (for example Notify.lk), add to `.env`:
```
NOTIFY_CHANNEL=sms
SMS_DRIVER=notifylk
NOTIFYLK_USER_ID=...
NOTIFYLK_API_KEY=...
NOTIFYLK_SENDER_ID=TRILINK
ADMIN_ALERT_PHONES=0771234567
```
Then run `php artisan optimize`. Users will then log in with their mobile number, and all messages go by SMS.

## Backups

Use **cPanel → Backup** at least weekly to download:
- the **MySQL database** (`businesslisting_db`),
- the folder `trilink-app/backend/public/uploads` (sellers' photos).

The code is already safe on GitHub.

## Troubleshooting

| Problem | Fix |
|---|---|
| "500 Server Error" | Read the latest log: `tail -50 ~/trilink-app/backend/storage/logs/laravel-*.log`. Usually wrong database details in `.env`, or PHP older than 8.2. |
| Setup stops at "Database" / Access denied | Rebuild the settings: `bash deploy/server-setup.sh --reset-env`. It asks again and **tests the database password before saving**, and makes a new secret key. The old file is kept as `.env.bak-DATE`. Also check the user is added to the database with ALL PRIVILEGES (B2). |
| `git clone` / `git pull`: "Permission denied (publickey)" | Deploy key missing or wrong: redo B4. |
| update.sh: "Not possible to fast-forward" | Someone edited files on the server. `cd ~/trilink-app && git status` shows them. To throw the server-side edits away: `git reset --hard origin/main`, then run update again. |
| Site won't open / too many redirects | HTTPS isn't active yet. Set `CANONICAL_REDIRECT=false` in `.env`, run `php artisan optimize`, and set it back to `true` after AutoSSL works. |
| Page shows a list of files | The domain isn't pointed to `trilink-app/backend/public` (B6). |
| Changes to `.env` do nothing | Settings are cached. Run `php artisan optimize`. |
| Photos fail to upload | `chmod 755 ~/trilink-app/backend/public/uploads`, and set `upload_max_filesize` to at least 10M in **Select PHP Version → Options**. |
| Login code email never arrives | Check **Admin → Settings → email & SMS log** for the error. Usually a wrong `MAIL_PASSWORD`, or Spam (Email Deliverability, B9). |
| `php` is the wrong version in Terminal | The scripts find PHP 8.2+ by themselves. For artisan commands, use the PHP path the setup script printed, for example `/opt/cpanel/ea-php83/root/usr/bin/php artisan optimize`. |

## No Terminal? (zip upload instead)

Run `php deploy/make-zip.php` on your computer. It builds a zip with everything included, using your settings from `deploy/live.env`. Upload it to your home folder in File Manager and extract it. Then either:
- run `bash deploy/server-setup.sh` inside the `trilink` folder, or
- open the `https://trilink.lk/install?token=...` link the build printed.
