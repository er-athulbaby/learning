<?php
// Usage: php tools/build-zip.php   → dist/cbse-maths.zip (run `composer install --no-dev` first)
declare(strict_types=1);
$root = dirname(__DIR__);
@mkdir("$root/dist");
$out = "$root/dist/cbse-maths.zip";
$zip = new ZipArchive();
$zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE);
foreach (['public_html', 'app', 'vendor'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace(chr(92), '/', substr($f->getPathname(), strlen($root) + 1));
        if ($rel === 'app/config.php' || $rel === 'vendor/.htaccess') continue;
        $zip->addFile($f->getPathname(), $rel);
    }
}
$zip->addFromString('vendor/.htaccess', "Require all denied\n");
$zip->addFile("$root/uploads/.htaccess", 'uploads/.htaccess');
$zip->addFile("$root/README.md", 'README.md');
$zip->close();
echo "Built $out (" . round(filesize($out) / 1024) . " KB)\n";
