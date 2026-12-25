<?php
$phpunitXml = __DIR__.'/phpunit.xml';
$phpunitApp = __DIR__.'/vendor/phpunit/phpunit/src/TextUI/Application.php';
$xmlOriginal = file_get_contents($phpunitXml);
$appOriginal = file_get_contents($phpunitApp);
if ($xmlOriginal === false || $appOriginal === false) { fwrite(STDERR, "Unable to read test configuration.\n"); exit(2); }
$xmlMysql = str_replace(['name="DB_CONNECTION" value="sqlite"','name="DB_DATABASE" value=":memory:"'], ['name="DB_CONNECTION" value="mysql"','name="DB_DATABASE" value="ahmad_alewisi_ai_qa_codex"'], $xmlOriginal);
$appCompat = str_replace('if (!is_readable($filename)) {', 'if (!is_file($filename)) {', $appOriginal);
try {
    file_put_contents($phpunitXml, $xmlMysql);
    file_put_contents($phpunitApp, $appCompat);
    passthru(escapeshellarg(PHP_BINARY).' artisan test', $exitCode);
} finally {
    file_put_contents($phpunitXml, $xmlOriginal);
    file_put_contents($phpunitApp, $appOriginal);
}
exit($exitCode ?? 2);
