<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

const MAX_FILE_SIZE_BYTES = 2 * 1024 * 1024 * 1024; // 2 Go
const DEFAULT_EXPIRATION_DAYS = 7;

try {
    cleanupExpiredFiles();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
        exit;
    }

    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Aucun fichier reçu.']);
        exit;
    }

    $file = $_FILES['file'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Erreur pendant l’upload.']);
        exit;
    }

    $originalName = trim((string) ($file['name'] ?? ''));
    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);

    if ($originalName === '' || $tmpPath === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Fichier invalide.']);
        exit;
    }

    if ($fileSize <= 0 || $fileSize > MAX_FILE_SIZE_BYTES) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Taille de fichier non autorisée (max 2 Go).']);
        exit;
    }

    $dangerousExtensions = [
        'php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'exe', 'bat', 'cmd',
        'com', 'msi', 'js', 'vbs', 'ps1', 'sh', 'dll', 'scr'
    ];
    $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
    if ($extension !== '' && in_array($extension, $dangerousExtensions, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Type de fichier interdit pour la sécurité.']);
        exit;
    }

    $safeOriginalName = preg_replace('/[^\w\-. ]/u', '_', $originalName) ?: 'fichier';
    $storedName = bin2hex(random_bytes(18)) . ($extension !== '' ? '.' . $extension : '');
    $token = bin2hex(random_bytes(16));

    $uploadDir = storageDir();
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Impossible de créer le dossier uploads.');
    }

    $destination = $uploadDir . '/' . $storedName;
    if (!move_uploaded_file($tmpPath, $destination)) {
        throw new RuntimeException('Échec du déplacement du fichier.');
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO files (
            file_name, stored_name, file_size, token, upload_date, expiration_date, download_count
         ) VALUES (
            :file_name, :stored_name, :file_size, :token, NOW(), DATE_ADD(NOW(), INTERVAL :expiration_days DAY), 0
         )'
    );
    $stmt->bindValue(':file_name', $safeOriginalName, PDO::PARAM_STR);
    $stmt->bindValue(':stored_name', $storedName, PDO::PARAM_STR);
    $stmt->bindValue(':file_size', $fileSize, PDO::PARAM_INT);
    $stmt->bindValue(':token', $token, PDO::PARAM_STR);
    $stmt->bindValue(':expiration_days', DEFAULT_EXPIRATION_DAYS, PDO::PARAM_INT);
    $stmt->execute();

    $baseUrl = sprintf(
        '%s://%s%s',
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http',
        $_SERVER['HTTP_HOST'] ?? 'localhost',
        rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\')
    );
    $downloadLink = $baseUrl . '/download.php?token=' . urlencode($token);

    echo json_encode([
        'success' => true,
        'message' => 'Votre fichier est prêt !',
        'token' => $token,
        'download_link' => $downloadLink,
        'file_name' => $safeOriginalName,
        'file_size' => $fileSize,
        'expires_in_days' => DEFAULT_EXPIRATION_DAYS
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ]);
}
