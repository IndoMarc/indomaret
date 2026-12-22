<?php
/**
 * Konfigurasi & Koneksi Database MySQL (PDO)
 */

const DB_HOST = 'db.fr-roub1.bengt.wasmernet.com';
const DB_PORT = '20184';
const DB_NAME = 'indomaret';
const DB_USER = 'user_51cb7c90';
const DB_PASS = 'pw_mcoNWqODy0PkT38ChJQGlPjr3vA660x5';

function getDbConnection(): ?PDO {
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log('Koneksi database gagal: ' . $e->getMessage());
        return null;
    }
}