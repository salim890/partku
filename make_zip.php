<?php

$sourceDir = realpath(__DIR__);
$parentDir = dirname($sourceDir);
$tempZipPath = $parentDir . DIRECTORY_SEPARATOR . 'partku_ready_hosting.zip';
$finalZipPath = $sourceDir . DIRECTORY_SEPARATOR . 'partku_ready_hosting.zip';

if (file_exists($tempZipPath)) {
    unlink($tempZipPath);
}
if (file_exists($finalZipPath)) {
    unlink($finalZipPath);
}

$zip = new ZipArchive();
if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Gagal membuat file ZIP di $tempZipPath\n");
}

$excludes = [
    'node_modules',
    '.git',
    '.phpunit.cache',
    'make_zip.php',
    'partku_ready_hosting.zip',
];

echo "Mempersiapkan pembuatan ZIP untuk upload hosting...\n";

$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);

$count = 0;
foreach ($files as $name => $file) {
    if (!$file->isDir()) {
        $filePath = $file->getRealPath();
        $relativePath = substr($filePath, strlen($sourceDir) + 1);
        $relativePath = str_replace('\\', '/', $relativePath);

        $skip = false;
        foreach ($excludes as $exc) {
            if (str_starts_with($relativePath, $exc . '/') || $relativePath === $exc) {
                $skip = true;
                break;
            }
        }

        if (!$skip) {
            $zip->addFile($filePath, $relativePath);
            $count++;
            if ($count % 1000 === 0) {
                echo "Telah mengemas $count file...\n";
            }
        }
    }
}

$zip->close();

copy($tempZipPath, $finalZipPath);

$sizeMb = round(filesize($finalZipPath) / (1024 * 1024), 2);
echo "============================================================\n";
echo "BERHASIL MEMBUAT FILE ZIP UNTUK HOSTING!\n";
echo "Lokasi 1: $finalZipPath\n";
echo "Lokasi 2: $tempZipPath\n";
echo "Total file terkemas: $count file\n";
echo "Ukuran ZIP: $sizeMb MB\n";
echo "============================================================\n";
