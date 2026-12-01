#!/bin/bash
# ------------------------------------------------------------------
# Trilink Holdings: FIRST-TIME setup in cPanel > Terminal.
#   cd ~/trilink && bash deploy/server-setup.sh
# Works for a GitHub clone or the upload zip. Safe to run again (keeps data).
# For later updates from GitHub use:  bash deploy/update.sh
# ------------------------------------------------------------------
set -e
cd "$(dirname "$0")/.."
APP_DIR="$(pwd)"
. deploy/find-php.sh

for ext in pdo_mysql mbstring openssl fileinfo gd curl; do
  "$PHP" -r "exit(extension_loaded('$ext') ? 0 : 1);" || echo "WARNING: PHP extension '$ext' is not enabled (cPanel > Select PHP Version > Extensions)"
done

# .env (live settings) is never in GitHub: create it the first time
if [ ! -f .env ]; then
  echo
  echo "== Live settings (.env). Answer the questions; press Enter to keep the [default]."
  cp .env.production.example .env
  read -rp "Database name [businesslisting_db]: " DBN;  DBN=${DBN:-businesslisting_db}
  read -rp "Database user [businesslisting_user]: " DBU; DBU=${DBU:-businesslisting_user}
  read -rsp "Database password: " DBP; echo
  read -rp "Admin email [admin@trilink.lk]: " ADM; ADM=${ADM:-admin@trilink.lk}
  read -rp "Your email for new-ad alerts (optional): " ALERT
  ADMP=$("$PHP" -r 'echo substr(str_replace(["+","/","="], "", base64_encode(random_bytes(18))), 0, 16);')
  # write values with PHP so passwords with + @ # $ etc. are stored safely
  DBN="$DBN" DBU="$DBU" DBP="$DBP" ADM="$ADM" ADMP="$ADMP" ALERT="$ALERT" "$PHP" -r '
    $e = file_get_contents(".env");
    $set = function ($k, $v) use (&$e) {
      $line = $k . "=\"" . addcslashes($v, "\"\\\\") . "\"";
      $e = preg_replace_callback("/^" . $k . "=.*$/m", fn () => $line, $e);
    };
    $set("DB_DATABASE", getenv("DBN")); $set("DB_USERNAME", getenv("DBU")); $set("DB_PASSWORD", getenv("DBP"));
    $set("ADMIN_EMAIL", getenv("ADM")); $set("ADMIN_PASSWORD", getenv("ADMP")); $set("ADMIN_ALERT_EMAILS", getenv("ALERT"));
    file_put_contents(".env", $e);'
  chmod 600 .env
  NEW_ADMIN_PASSWORD="$ADMP"
fi

echo "== Packages (composer)"
composer_install

if ! grep -q '^APP_KEY=base64:' .env; then
  "$PHP" artisan key:generate --force
fi

echo "== Folders and permissions"
mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app bootstrap/cache public/uploads
chmod -R u+rwX,g+rwX storage bootstrap/cache
chmod 755 public/uploads

# the web installer is not needed when using Terminal
sed -i 's/^INSTALL_TOKEN=.*/INSTALL_TOKEN=/' .env

echo "== Database"
"$PHP" artisan config:clear >/dev/null
"$PHP" artisan migrate --force
"$PHP" artisan db:seed --class=CatalogSeeder --force
"$PHP" artisan db:seed --class=AdminSeeder --force

echo "== Caches"
"$PHP" artisan optimize

echo
echo "============================================================"
echo " Done. Admin panel: $(grep '^APP_URL=' .env | cut -d= -f2)/admin"
if [ -n "$NEW_ADMIN_PASSWORD" ]; then
  echo " Admin login: $(grep '^ADMIN_EMAIL=' .env | cut -d= -f2 | tr -d '"')  /  $NEW_ADMIN_PASSWORD   (write it down)"
fi
echo
echo " Add this cron job (cPanel > Cron Jobs, Common Settings: Once Per Minute):"
echo "   $PHP $APP_DIR/artisan schedule:run >> /dev/null 2>&1"
echo "============================================================"
