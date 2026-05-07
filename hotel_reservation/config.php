<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'hotel_reservation';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

function envOrDefault(string $key, string $default): string
{
    $value = getenv($key);
    return is_string($value) && $value !== '' ? $value : $default;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbHost = envOrDefault('APP_DB_HOST', DB_HOST);
    $dbName = envOrDefault('APP_DB_NAME', DB_NAME);
    $dbUser = envOrDefault('APP_DB_USER', DB_USER);
    $dbPass = getenv('APP_DB_PASS');
    if (!is_string($dbPass)) {
        $dbPass = DB_PASS;
    }
    $dbCharset = envOrDefault('APP_DB_CHARSET', DB_CHARSET);

    $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=' . $dbCharset;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
    return $pdo;
}

