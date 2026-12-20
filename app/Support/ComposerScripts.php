<?php

namespace App\Support;

use Composer\Script\Event;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\PackageManifest;

class ComposerScripts
{
    /**
     * Rebuild the cached package manifest without spawning a subprocess.
     */
    public static function discoverPackages(Event $event): void
    {
        $vendorDir = $event->getComposer()->getConfig()->get('vendor-dir');
        require_once $vendorDir.'/autoload.php';

        $basePath = getcwd() ?: dirname($vendorDir);
        if (! is_file($basePath.'/composer.json') && is_file(dirname($vendorDir).'/composer.json')) {
            $basePath = dirname($vendorDir);
        }

        $cacheDir = $basePath.'/bootstrap/cache';
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $manifestPath = $cacheDir.'/packages.php';

        $manifest = new PackageManifest(
            new Filesystem,
            $basePath,
            $manifestPath,
        );

        $manifest->build();

        $discovered = is_file($manifestPath) ? (array) require $manifestPath : [];

        $io = $event->getIO();
        $io->write('<info>Discovering packages</info>');

        foreach (array_keys($discovered) as $package) {
            $io->write('  - '.$package);
        }
    }
}
