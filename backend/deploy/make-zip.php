<?php

/*
|--------------------------------------------------------------------------
| Build an upload-ready zip for cPanel.
|--------------------------------------------------------------------------
| Run on your computer, from the backend folder:
|     php deploy/make-zip.php
|
| It copies the app to a temporary folder, installs production packages only
| (composer install --no-dev), adds a .env with a fresh APP_KEY and a one-time
| INSTALL_TOKEN, and writes deploy/trilink-deploy-YYYYMMDD-HHMM.zip
| (everything inside a "trilink/" folder).
*/

$root = dirname(__DIR__);
$stamp = date('Ymd-Hi');
$stage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "trilink-build-{$stamp}";
$zipPath = __DIR__ . DIRECTORY_SEPARATOR . "trilink-deploy-{$stamp}.zip";
$composer = getenv('COMPOSER_BIN') ?: 'composer';

$skip = [
    '#^vendor/#', '#^node_modules/#', '#^\.git/#', '#^\.env$#', '#^tests/#', '#^deploy/.*\.zip$#', '#^deploy/live\.env$#',
    '#^storage/logs/.+#', '#^storage/framework/(sessions|views|cache)/.+#', '#^storage/app/.+#',
    '#^bootstrap/cache/.+\.php$#', '#^database/.*\.sqlite#', '#^public/uploads/(?!\.gitignore$).+#',
    '#^\.phpunit#', '#^public/hot$#',
];

echo "1/4  Copying files to {$stage}\n";
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $file) {
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    foreach ($skip as $re) {
        if (preg_match($re, $rel)) {
            continue 2;
        }
    }
    $dest = $stage . '/' . $rel;
    if ($file->isDir()) {
        @mkdir($dest, 0755, true);
    } else {
        @mkdir(dirname($dest), 0755, true);
        copy($file->getPathname(), $dest);
    }
}
foreach (['storage/logs', 'storage/framework/sessions', 'storage/framework/views', 'storage/framework/cache/data', 'storage/app/public', 'bootstrap/cache', 'public/uploads'] as $d) {
    @mkdir("{$stage}/{$d}", 0755, true);
}

echo "2/4  composer install --no-dev (production packages only)\n";
// a quoted "composer" breaks the Windows composer.bat launcher, so quote only real paths with spaces
$bin = str_contains($composer, ' ') ? escapeshellarg($composer) : $composer;
$cmd = $bin . ' install --no-dev --optimize-autoloader --no-interaction --no-progress --working-dir=' . escapeshellarg($stage);
passthru($cmd, $code);
if ($code !== 0) {
    fwrite(STDERR, "composer install failed\n");
    cleanup($stage);
    exit(1);
}

echo "3/4  Writing .env with a new APP_KEY and INSTALL_TOKEN\n";
$env = file_get_contents("{$root}/.env.production.example");
$key = 'base64:' . base64_encode(random_bytes(32));
$token = bin2hex(random_bytes(16));
$env = preg_replace('/^APP_KEY=.*$/m', "APP_KEY={$key}", $env);
$env = preg_replace('/^INSTALL_TOKEN=.*$/m', "INSTALL_TOKEN={$token}", $env);
// real live values (database, admin...) from deploy/live.env, which is never committed
$live = __DIR__ . '/live.env';
if (is_file($live)) {
    foreach (file($live, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(ltrim($line), '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $env = preg_match('/^' . preg_quote($k, '/') . '=/m', $env)
            ? preg_replace_callback('/^' . preg_quote($k, '/') . '=.*$/m', fn () => "{$k}={$v}", $env)
            : rtrim($env) . "\n{$k}={$v}\n";
    }
    echo "     + merged settings from deploy/live.env\n";
}
file_put_contents("{$stage}/.env", $env);

echo "4/4  Creating zip\n";
$zip = new ZipArchive();
$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $file) {
    $rel = 'trilink/' . str_replace('\\', '/', substr($file->getPathname(), strlen($stage) + 1));
    $file->isDir() ? $zip->addEmptyDir($rel) : $zip->addFile($file->getPathname(), $rel);
}
$zip->close();

cleanup($stage);

$mb = round(filesize($zipPath) / 1048576, 1);
echo "\nDone: {$zipPath} ({$mb} MB)\n";
echo "Installer link after upload:  https://trilink.lk/install?token={$token}\n";
echo "Keep this token private. Remove INSTALL_TOKEN from .env after installing.\n";

/** Remove the temporary build folder (only ever the trilink-build-* folder this script created). */
function cleanup(string $dir): void
{
    if (! is_dir($dir) || ! str_contains(basename($dir), 'trilink-build-')) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($dir);
}
