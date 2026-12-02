<?php

$database = getenv('DB_DATABASE') ?: '';
$host = getenv('DB_HOST') ?: '';
if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql'
    || ! preg_match('/^test_[a-zA-Z0-9_]+$/D', $database)
    || ! in_array($host, ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Refusing to run: use APP_ENV=testing and a local MySQL database named test_*.\n");
    exit(2);
}
require __DIR__.'/../vendor/autoload.php';
