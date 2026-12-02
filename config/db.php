<?php

function config(string $clave)
{
    static $datos = null;
    if ($datos === null) {
        $datos = require __DIR__ . '/config.php';
    }
    return $datos[$clave] ?? null;
}

function conexion(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . config('db_host') . ';dbname=' . config('db_nombre') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, config('db_usuario'), config('db_clave'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    return $pdo;
}
