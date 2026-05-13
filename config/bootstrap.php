<?php

$rootPath = dirname(__DIR__);
$autoloadPath = $rootPath . '/vendor/autoload.php';

if (!is_file($autoloadPath)) {
    exit('Composer dependencies are missing. Run composer install first.');
}

require_once $autoloadPath;

$envPath = $rootPath . '/.env';
if (is_file($envPath) && class_exists(\Dotenv\Dotenv::class)) {
    $dotenv = \Dotenv\Dotenv::createImmutable($rootPath);
    $dotenv->safeLoad();
}
