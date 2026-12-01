# Shared by server-setup.sh and update.sh: sets $PHP (8.2+) and $COMPOSER.
# cPanel often has several PHP versions; the plain "php" command may be an old one.

PHP=""
for c in "${PHP_BIN:-php}" /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php \
         /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php /usr/local/bin/php; do
  if command -v "$c" >/dev/null 2>&1 && "$c" -r 'exit(version_compare(PHP_VERSION, "8.2", "<") ? 1 : 0);' >/dev/null 2>&1; then
    PHP="$(command -v "$c")"; break
  fi
done
if [ -z "$PHP" ]; then
  echo "ERROR: PHP 8.2 or newer not found. In cPanel > Select PHP Version choose 8.2+, or run with PHP_BIN=/path/to/php"
  exit 1
fi
echo "Using PHP $("$PHP" -r 'echo PHP_VERSION;') ($PHP)"

# Composer: use the host's, or download composer.phar into ~/bin once
if [ -f "$HOME/bin/composer.phar" ]; then
  COMPOSER="$PHP $HOME/bin/composer.phar"
elif command -v composer >/dev/null 2>&1; then
  COMPOSER="$PHP $(command -v composer)"
else
  echo "Composer not found: downloading it to ~/bin/composer.phar"
  mkdir -p "$HOME/bin"
  "$PHP" -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', getenv('HOME') . '/bin/composer.phar');"
  COMPOSER="$PHP $HOME/bin/composer.phar"
fi

composer_install() {
  COMPOSER_MEMORY_LIMIT=-1 $COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress
}
