#!/bin/bash
# ------------------------------------------------------------------
# Trilink Holdings: FIRST-TIME setup in cPanel > Terminal.
#   cd ~/trilink-app/backend && bash deploy/server-setup.sh
#
# Rebuild .env from scratch (old one is kept as .env.bak-DATE), new secret key:
#   bash deploy/server-setup.sh --reset-env
# No questions (values on the command line, single quotes keep + @ $ safe):
#   TL_DB_PASS='secret' TL_MAIL_PASS='secret' bash deploy/server-setup.sh --reset-env
# Optional: TL_DB_NAME TL_DB_USER TL_ADMIN_EMAIL TL_ALERT_EMAIL
#
# Safe to run again (keeps data). For updates from GitHub use: bash deploy/update.sh
# ------------------------------------------------------------------
set -e
cd "$(dirname "$0")/.."
APP_DIR="$(pwd)"
. deploy/find-php.sh

for ext in pdo_mysql mbstring openssl fileinfo gd curl; do
  "$PHP" -r "exit(extension_loaded('$ext') ? 0 : 1);" || echo "WARNING: PHP extension '$ext' is not enabled (cPanel > Select PHP Version > Extensions)"
done

if [ "$1" = "--reset-env" ] && [ -f .env ]; then
  BAK=".env.bak-$(date +%Y%m%d-%H%M%S)"
  mv .env "$BAK"
  chmod 600 "$BAK"
  echo "Old settings saved as $BAK"
fi

# returns 0 if the database login works
db_ok() {
  DBN="$1" DBU="$2" DBP="$3" "$PHP" -r '
    try { new PDO("mysql:host=localhost;dbname=" . getenv("DBN"), getenv("DBU"), getenv("DBP")); }
    catch (Throwable $e) { fwrite(STDERR, "   " . $e->getMessage() . "\n"); exit(1); }'
}

# .env (live settings) is never in GitHub: create it the first time
if [ ! -f .env ]; then
  echo
  echo "== Live settings (.env). Press Enter to keep the [default]."
  DBN="${TL_DB_NAME:-}"; DBU="${TL_DB_USER:-}"; DBP="${TL_DB_PASS:-}"
  if [ -n "$DBP" ]; then
    # password given on the command line: use defaults for everything not given, ask nothing
    DBN=${DBN:-businesslisting_db}; DBU=${DBU:-businesslisting_user}
    TL_ADMIN_EMAIL=${TL_ADMIN_EMAIL:-admin@trilink.lk}; TL_ALERT_EMAIL=${TL_ALERT_EMAIL-}; TL_MAIL_PASS=${TL_MAIL_PASS-}
  fi
  [ -n "$DBN" ] || { read -rp "Database name [businesslisting_db]: " DBN; DBN=${DBN:-businesslisting_db}; }
  [ -n "$DBU" ] || { read -rp "Database user [businesslisting_user]: " DBU; DBU=${DBU:-businesslisting_user}; }

  # check the password against MySQL before saving it (catches typos)
  if [ -n "$DBP" ]; then
    db_ok "$DBN" "$DBU" "$DBP" || { echo "ERROR: database login failed with TL_DB_PASS. Check the password in cPanel > MySQL Databases."; exit 1; }
  else
    for try in 1 2 3 4 5; do
      read -rsp "Database password (hidden while typing): " DBP; echo
      if db_ok "$DBN" "$DBU" "$DBP"; then break; fi
      echo "   Login failed, try again ($try/5). Check: cPanel > MySQL Databases, user added to the database with ALL PRIVILEGES."
      [ "$try" = 5 ] && exit 1
    done
  fi
  echo "   Database login OK"

  ADM="${TL_ADMIN_EMAIL:-}"; ALERT="${TL_ALERT_EMAIL-unset}"; MAILP="${TL_MAIL_PASS-unset}"
  [ -n "$ADM" ] || { read -rp "Admin email [admin@trilink.lk]: " ADM; ADM=${ADM:-admin@trilink.lk}; }
  [ "$ALERT" != "unset" ] || { read -rp "Your email for new-ad alerts (optional): " ALERT; }
  [ "$MAILP" != "unset" ] || { read -rsp "Password of noreply@trilink.lk mailbox (Enter to add later): " MAILP; echo; }
  ADMP=$("$PHP" -r 'echo substr(str_replace(["+","/","="], "", base64_encode(random_bytes(18))), 0, 16);')

  cp .env.production.example .env
  chmod 600 .env
  # write values with PHP so passwords with + @ # $ " etc. are stored safely
  V_DBN="$DBN" V_DBU="$DBU" V_DBP="$DBP" V_ADM="$ADM" V_ADMP="$ADMP" V_ALERT="$ALERT" V_MAILP="$MAILP" "$PHP" -r '
    $e = file_get_contents(".env");
    $set = function ($k, $v) use (&$e) {
      $line = $k . "=\"" . addcslashes((string) $v, "\"\\\\") . "\"";
      $e = preg_replace_callback("/^" . $k . "=.*$/m", fn () => $line, $e);
    };
    $set("DB_DATABASE", getenv("V_DBN")); $set("DB_USERNAME", getenv("V_DBU")); $set("DB_PASSWORD", getenv("V_DBP"));
    $set("ADMIN_EMAIL", getenv("V_ADM")); $set("ADMIN_PASSWORD", getenv("V_ADMP"));
    $set("ADMIN_ALERT_EMAILS", getenv("V_ALERT")); $set("MAIL_PASSWORD", getenv("V_MAILP"));
    file_put_contents(".env", $e);'
  NEW_ADMIN_PASSWORD="$ADMP"
  echo "   Saved .env"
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
SEED_OUT="$("$PHP" artisan db:seed --class=AdminSeeder --force 2>&1)" || { echo "$SEED_OUT"; exit 1; }
echo "$SEED_OUT"

echo "== Caches"
"$PHP" artisan optimize

echo
echo "============================================================"
echo " Done. Admin panel: $(grep '^APP_URL=' .env | cut -d= -f2)/admin"
if [ -n "$NEW_ADMIN_PASSWORD" ] && echo "$SEED_OUT" | grep -q "Admin created"; then
  echo " Admin login: $(grep '^ADMIN_EMAIL=' .env | cut -d= -f2 | tr -d '"')  /  $NEW_ADMIN_PASSWORD   (write it down)"
elif ! echo "$SEED_OUT" | grep -q "Admin created"; then
  echo " Admin account already existed: its password was not changed."
fi
echo
echo " Add this cron job (cPanel > Cron Jobs, Common Settings: Once Per Minute):"
echo "   $PHP $APP_DIR/artisan schedule:run >> /dev/null 2>&1"
echo "============================================================"
