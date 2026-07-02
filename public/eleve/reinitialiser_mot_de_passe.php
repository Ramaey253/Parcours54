<?php
// public/eleve/reinitialiser_mot_de_passe.php
// Ajouté par Claude pour compléter le flux "mot de passe oublié" : la page qui
// manquait pour permettre de réellement changer le mot de passe une fois le lien
// (réel ou démo) reçu.

define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';

session_start();

$token   = trim($_GET['token'] ?? $_POST['token'] ?? '');
$erreur  = null;
$succes  = false;

if ($token === '') {
    $erreur = "Lien invalide ou incomplet.";
} else {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, prenom FROM utilisateurs WHERE token_recup = ? AND token_expiration > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        $erreur = "Ce lien de réinitialisation est invalide ou a expiré. Merci de refaire une demande.";
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $mdp1 = $_POST['mdp'] ?? '';
        $mdp2 = $_POST['mdp_confirm'] ?? '';

        if (strlen($mdp1) < 6) {
            $erreur = "Le mot de passe doit contenir au moins 6 caractères.";
        } elseif ($mdp1 !== $mdp2) {
            $erreur = "Les deux mots de passe ne correspondent pas.";
        } else {
            $hash = password_hash($mdp1, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ?, token_recup = NULL, token_expiration = NULL WHERE id = ?");
            $upd->execute([$hash, $user['id']]);
            $succes = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser le mot de passe - ParcoursAvenir</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style_connexion_eleve_theme.css">
</head>
<body>
    <a href="../index.php" class="btn-retour"><i class="fa-solid fa-arrow-left"></i> Retour</a>

    <div class="night-decor"></div>

    <div class="login-container">
        <h2 class="login-title">NOUVEAU MOT DE PASSE</h2>
        <p class="login-subtitle">CHOISISSEZ-EN UN SOLIDE</p>

        <?php if ($erreur): ?>
            <div class="error-box"><?php echo htmlspecialchars($erreur); ?></div>
        <?php endif; ?>

        <?php if ($succes): ?>
            <div class="success-box">
                Votre mot de passe a été mis à jour avec succès.
                <br><a href="../connexion.php" style="color:#0ef;">Se connecter maintenant</a>
            </div>
        <?php elseif (!$erreur || isset($user)): ?>
            <?php if (isset($user) && $user): ?>
            <form action="" method="post">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <div class="input-field">
                    <input type="password" name="mdp" placeholder="NOUVEAU MOT DE PASSE" required minlength="6">
                </div>
                <div class="input-field">
                    <input type="password" name="mdp_confirm" placeholder="CONFIRMER LE MOT DE PASSE" required minlength="6">
                </div>
                <button type="submit" class="btn-submit">ENREGISTRER</button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
