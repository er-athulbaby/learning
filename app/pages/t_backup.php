<?php
extend_time(300);
$tmp = tempnam(sys_get_temp_dir(), 'bk');
register_shutdown_function(fn() => @unlink($tmp));
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Could not create backup file.');

$sql = "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n";
foreach (['users', 'chapters', 'submodules', 'questions', 'submissions', 'settings'] as $t) {
    $sql .= "DROP TABLE IF EXISTS `$t`;\n" . q("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1] . ";\n";
    foreach (q("SELECT * FROM `$t`") as $row) {
        $vals = array_map(fn($v) => $v === null ? 'NULL' : db()->quote((string)$v), $row);
        $sql .= "INSERT INTO `$t` VALUES (" . implode(', ', $vals) . ");\n";
    }
}
$sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
$zip->addFromString('database.sql', $sql);

$it = is_dir(UPLOADS) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UPLOADS, FilesystemIterator::SKIP_DOTS)) : [];
foreach ($it as $file) {
    $name = 'uploads/' . str_replace('\\', '/', substr($file->getPathname(), strlen(UPLOADS) + 1));
    $zip->addFile($file->getPathname(), $name);
    if (str_ends_with(strtolower($name), ".jpg")) $zip->setCompressionName($name, ZipArchive::CM_STORE);
}
$zip->close();

header('Content-Type: application/zip');
header('Cache-Control: no-store');
header('Content-Disposition: attachment; filename="maths10-backup-' . date('Y-m-d') . '.zip"');
header('Content-Length: ' . filesize($tmp));
readfile($tmp);
unlink($tmp);
