<?php
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_PORT = 3306;

const DB_NAME = 'nebulanest';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NAME = 'StayNest';
const MAIL_FROM_ADDRESS = 'yourgmail@gmail.com';
const MAIL_FROM_NAME = APP_NAME;
const MAIL_TRANSPORT = 'log';
const MAIL_LOG_DIR = __DIR__ . '/storage/mail';
const SMTP_HOST = 'smtp.gmail.com';
const SMTP_PORT = 587;
const SMTP_ENCRYPTION = 'tls';
const SMTP_USERNAME = 'yourgmail@gmail.com';
const SMTP_PASSWORD = 'your-16-digit-app-password';
const SMTP_TIMEOUT = 20;
const PASSWORD_RESET_OTP_TTL_MINUTES = 10;

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}
