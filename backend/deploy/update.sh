#!/bin/bash
# ------------------------------------------------------------------
# Trilink Holdings: pull the latest code from GitHub and apply it.
#   cd ~/trilink && bash deploy/update.sh
# Keeps .env, the database and uploaded photos. Visitors see a short
# "back soon" page while it runs (usually under a minute).
# ------------------------------------------------------------------
set -e
cd "$(dirname "$0")/.."
. deploy/find-php.sh

REPO_DIR="$(git rev-parse --show-toplevel)"
BEFORE="$(git -C "$REPO_DIR" rev-parse --short HEAD)"

echo "== Getting the latest code from GitHub"
git -C "$REPO_DIR" pull --ff-only
AFTER="$(git -C "$REPO_DIR" rev-parse --short HEAD)"
if [ "$BEFORE" = "$AFTER" ] && [ "$1" != "--force" ]; then
  echo "Already up to date ($AFTER). Nothing to do. (Use: bash deploy/update.sh --force to re-run anyway.)"
  exit 0
fi
git -C "$REPO_DIR" log --oneline "$BEFORE..$AFTER" 2>/dev/null | head -20

# maintenance page while updating; always switch it off again, even on error
"$PHP" artisan down --retry=30 || true
trap '"$PHP" artisan up' EXIT

echo "== Packages (composer)"
composer_install

echo "== Database changes"
"$PHP" artisan migrate --force
"$PHP" artisan db:seed --class=CatalogSeeder --force

# keep people logged in for 30 days (older .env files had 2 hours or 7 days)
if grep -q '^SESSION_LIFETIME=' .env; then
  CUR="$(grep '^SESSION_LIFETIME=' .env | head -1 | cut -d= -f2 | tr -dc '0-9')"
  if [ "${CUR:-0}" -lt 43200 ]; then sed -i 's/^SESSION_LIFETIME=.*/SESSION_LIFETIME=43200/' .env; echo "Login now lasts 30 days."; fi
else
  echo 'SESSION_LIFETIME=43200' >> .env; echo "Login now lasts 30 days."
fi

echo "== Caches"
"$PHP" artisan optimize:clear >/dev/null
"$PHP" artisan optimize

echo
echo "Updated $BEFORE -> $AFTER. Site is live again."
