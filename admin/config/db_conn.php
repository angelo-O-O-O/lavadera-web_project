<?php
declare(strict_types=1);

function admin_db(): mysqli
{
    static $db = null;
    if ($db instanceof mysqli) return $db;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $host = getenv('LAVADERA_DB_HOST') ?: '127.0.0.1';
    $user = getenv('LAVADERA_DB_USER') ?: 'root';
    $pass = getenv('LAVADERA_DB_PASSWORD') ?: '';
    $name = getenv('LAVADERA_DB_NAME') ?: 'lavadera_db';
    $port = (int) (getenv('LAVADERA_DB_PORT') ?: 3306);
    $db = new mysqli($host, $user, $pass, $name, $port);
    $db->set_charset('utf8mb4');
    return $db;
}
