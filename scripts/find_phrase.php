<?php
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../resources/views'));
foreach ($files as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        if (strpos($content, 's2_study_approved') !== false) {
            echo "Found s2_study_approved in: " . $file->getPathname() . "\n";
        }
    }
}
