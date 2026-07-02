<?php
/**
 * Script de réparation des mots de passe démo.
 * A exécuter une seule fois via le navigateur ou la CLI,
 * puis supprimer ce fichier.
 */
define('PA_APP', true);
require_once __DIR__ . '/../config/app.php';

$oldHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
$newHash = '$2y$10$6u1XR6oDXNk2aDqCKshENOc0lxCmiVrT2C1uKtcywvSd4S/Tnm/y.'; // demo1234

try {
    $pdo = db();
    $st = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE mot_de_passe = ?');
    $st->execute([$newHash, $oldHash]);
    $count = $st->rowCount();
} catch (Exception $e) {
    http_response_code(500);
    echo '<h1>Erreur</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réparation mot de passe démo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4">Réparation du mot de passe démo</h1>
                <p class="mb-3">Mise à jour des comptes utilisant l'ancien hash de mot de passe.</p>
                <div class="alert alert-success">
                    <?= $count ?> compte(s) mis à jour.<br>
                    Vous pouvez maintenant vous connecter avec <strong>demo1234</strong>.
                </div>
                <p>Supprimez ce fichier après utilisation.</p>
                <a href="<?= BASE_URL ?>/connexion.php" class="btn btn-primary">Retour connexion</a>
            </div>
        </div>
    </div>
</body>
</html>
