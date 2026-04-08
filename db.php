<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'youtransfer';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Dossier de stockage hors répertoire public.
 */
function storageDir(): string
{
    return dirname(__DIR__, 2) . '/youtransfer_uploads';
}

/**
 * Retourne une connexion PDO partagée.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}

/**
 * Supprime les fichiers expirés de la base et du stockage.
 */
function cleanupExpiredFiles(): void
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, stored_name FROM files WHERE expiration_date <= NOW()');
    $stmt->execute();
    $expiredFiles = $stmt->fetchAll();

    if (!$expiredFiles) {
        return;
    }

    $deleteStmt = $pdo->prepare('DELETE FROM files WHERE id = :id');

    foreach ($expiredFiles as $file) {
        $path = storageDir() . '/' . $file['stored_name'];
        if (is_file($path)) {
            @unlink($path);
        }

        $deleteStmt->execute(['id' => (int) $file['id']]);
    }
}
