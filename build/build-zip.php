<?php
/**
 * build-zip.php — بناء حزمة تثبيت com_trainingeval.zip بشكل قياسي
 *
 * لماذا هذا السكربت؟ أداة Compress-Archive في PowerShell 5.1 تكتب أسماء
 * الإدخالات داخل ملف zip بفواصل "\" بدل "/"، فيفشل استخراجها لدى Joomla.
 * مكتبة ZipArchive في PHP تكتب الإدخالات بالفواصل القياسية "/" دائماً.
 *
 * الاستخدام:
 *   php build-zip.php [مجلد المصدر] [ملف الإخراج]
 * الافتراضي:
 *   php build-zip.php  (يعمل من مجلد build داخل جذر المشروع)
 */

$base   = isset($argv[1]) ? rtrim($argv[1], '/\\') : dirname(__DIR__) . '/com_trainingeval';
$output = isset($argv[2]) ? $argv[2] : dirname(__DIR__) . '/com_trainingeval.zip';

if (!is_dir($base)) {
	fwrite(STDERR, "Source folder not found: $base\n");
	exit(1);
}

$zip = new ZipArchive();

if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
	fwrite(STDERR, "Cannot create zip: $output\n");
	exit(1);
}

$files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
);

$count = 0;

foreach ($files as $file) {
	if ($file->isFile()) {
		$relative = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
		$zip->addFile($file->getPathname(), $relative);
		$count++;
	}
}

$zip->close();

echo "Built: $output ($count files, " . round(filesize($output) / 1024) . " KB)\n";
