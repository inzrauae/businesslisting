<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Web installer for cPanel accounts without SSH/Terminal.
 * 1. Set INSTALL_TOKEN=some-long-random-text in .env
 * 2. Open https://your-domain/install?token=some-long-random-text
 * 3. Remove INSTALL_TOKEN from .env afterwards (the page returns 404 when it is empty).
 */
class InstallController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = (string) config('services.install_token');
        abort_if($token === '' || ! hash_equals($token, (string) $request->query('token')), 404);

        $out = [];
        $run = function (string $label, callable $fn) use (&$out) {
            try {
                $out[] = "✔ {$label}" . (($r = $fn()) ? "\n" . trim($r) : '');
            } catch (Throwable $e) {
                $out[] = "✘ {$label}: " . $e->getMessage();
            }
        };

        $run('Folders', function () {
            foreach (['uploads/listings'] as $dir) {
                File::ensureDirectoryExists(public_path($dir), 0755);
            }
            foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $dir) {
                File::ensureDirectoryExists(storage_path($dir), 0755);
            }
        });
        $run('Database tables', fn () => Artisan::call('migrate', ['--force' => true]) === 0 ? Artisan::output() : throw new \RuntimeException(Artisan::output()));
        $run('Categories, districts & packages', fn () => Artisan::call('db:seed', ['--class' => 'CatalogSeeder', '--force' => true]) === 0 ? '' : Artisan::output());
        $run('Admin account', fn () => Artisan::call('db:seed', ['--class' => 'AdminSeeder', '--force' => true]) === 0 ? Artisan::output() : '');
        $run('Clear caches', fn () => Artisan::call('optimize:clear') === 0 ? '' : Artisan::output());
        if (app()->environment('production')) {
            $run('Cache config & routes', fn () => Artisan::call('optimize') === 0 ? '' : Artisan::output());
        }

        $out[] = "\nDone. Now REMOVE the INSTALL_TOKEN line from .env so this page is switched off.";

        return response(implode("\n", $out), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
