<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

cleanupExpiredFiles();

$token = '';
if (isset($_GET['token'])) {
    $token = trim((string) $_GET['token']);
} elseif (isset($_GET['t'])) {
    $token = trim((string) $_GET['t']);
}

if ($token === '' || !preg_match('/^[a-f0-9]{20,64}$/', $token)) {
    http_response_code(400);
    $error = 'Lien invalide.';
} else {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM files WHERE token = :token LIMIT 1');
    $stmt->execute(['token' => $token]);
    $fileRow = $stmt->fetch();

    if (!$fileRow) {
        http_response_code(404);
        $error = 'Ce fichier est introuvable ou a expiré.';
    } elseif (strtotime((string) $fileRow['expiration_date']) <= time()) {
        $path = storageDir() . '/' . $fileRow['stored_name'];
        if (is_file($path)) {
            @unlink($path);
        }
        $deleteStmt = $pdo->prepare('DELETE FROM files WHERE id = :id');
        $deleteStmt->execute(['id' => (int) $fileRow['id']]);

        http_response_code(410);
        $error = 'Ce fichier a expiré.';
    } else {
        $path = storageDir() . '/' . $fileRow['stored_name'];
        if (!is_file($path)) {
            http_response_code(404);
            $error = 'Le fichier n’existe plus sur le serveur.';
        } else {
            if (isset($_GET['download']) && $_GET['download'] === '1') {
                $updateStmt = $pdo->prepare(
                    'UPDATE files SET download_count = download_count + 1 WHERE id = :id'
                );
                $updateStmt->execute(['id' => (int) $fileRow['id']]);

                header('Content-Description: Transfert de fichier');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename((string) $fileRow['file_name']) . '"');
                header('Content-Length: ' . filesize($path));
                header('Pragma: public');
                readfile($path);
                exit;
            }
        }
    }
}

function humanFileSize(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    $value = $bytes;
    while ($value >= 1024 && $i < count($units) - 1) {
        $value /= 1024;
        $i++;
    }
    return number_format($value, $i === 0 ? 0 : 2, ',', ' ') . ' ' . $units[$i];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Téléchargement de fichier</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="download-body">
<main class="download-wrapper">
    <section class="download-card">
        <h1>Télécharger le fichier</h1>
        <?php if (isset($error)): ?>
            <p class="status status-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <p><strong>Nom :</strong> <?= htmlspecialchars((string) $fileRow['file_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Taille :</strong> <?= humanFileSize((int) $fileRow['file_size']) ?></p>
            <p><strong>Expire le :</strong> <?= htmlspecialchars((string) $fileRow['expiration_date'], ENT_QUOTES, 'UTF-8') ?></p>
            <a class="btn btn-primary" href="?token=<?= urlencode($token) ?>&download=1">Télécharger</a>
        <?php endif; ?>
        <p class="back-link"><a href="index.html">Retour à l’envoi</a></p>
    </section>
</main>
</body>
</html>
