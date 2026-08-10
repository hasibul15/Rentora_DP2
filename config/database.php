<?php

require_once __DIR__.'/config.php';
function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host='.env('DB_HOST', '127.0.0.1').';dbname='.env('DB_NAME', 'rentora').';charset=utf8mb4', env('DB_USER', 'root'), env('DB_PASS'));
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    return $pdo;
}
