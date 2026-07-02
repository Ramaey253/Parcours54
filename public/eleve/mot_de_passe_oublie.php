<?php
session_start();
$erreur    = $_SESSION['erreur_recuperation'] ?? null;
$succes    = $_SESSION['succes_recuperation'] ?? null;
$lien_demo = $_SESSION['lien_demo_recuperation'] ?? null;
unset($_SESSION['erreur_recuperation'], $_SESSION['succes_recuperation'], $_SESSION['lien_demo_recuperation']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - ParcoursAvenir</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Réutilisation du même fichier CSS pour garder l'ambiance nocturne -->
    <link rel="stylesheet" href="../assets/css/style_connexion_eleve_theme.css">
    <style>
        /* Petite adaptation pour le texte d'explication */
        .info-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
            text-align: center;
            margin-bottom: 25px;
            line-height: 1.5;
            padding: 0 10px;
        }
        /* Alerte de succès verte adaptée au thème */
        .success-box {
            background: rgba(0, 238, 255, 0.1);
            border: 1px solid #0ef;
            color: #0ef;
            padding: 10px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-bottom: 20px;
            width: 100%;
            text-align: center;
            box-shadow: 0 0 10px rgba(0, 238, 255, 0.2);
        }
    </style>
</head>
<body>

    <!-- Bouton Retour à la page de connexion de l'élève -->
    <a href="connexion_eleve.php" class="btn-retour"><i class="fa-solid fa-arrow-left"></i> Retour</a>

    <!-- Éléments de décor en CSS (Style de l'image d47ea2aa0fa4307393cdbc998f9a3ce3.jpg) -->
    <div class="night-decor">
        <div class="moon"></div>
        <div class="cloud c1"></div>
        <div class="cloud c2"></div>
        <div class="cloud c3"></div>
        <div class="star s1"></div>
        <div class="star s2"></div>
        <div class="star s3"></div>
        <div class="mountain m1"></div>
        <div class="mountain m2"></div>
    </div>

    <!-- Conteneur Central du Formulaire -->
    <div class="login-box">
        
        <!-- Avatar circulaire avec un cadenas -->
        <div class="avatar-container">
            <div class="avatar-gradient-border">
                <div class="avatar-inner">
                    <i class="fa-solid fa-lock-open" style="font-size: 2.5rem; color: #15305b;"></i>
                </div>
            </div>
        </div>

        <h2 class="login-title">RÉCUPÉRATION</h2>
        <p class="login-subtitle">MOT DE PASSE</p>

        <p class="info-text">
            Saisis ton adresse email. Un lien de réinitialisation te sera envoyé si ton compte existe.
        </p>

        <!-- Gestion des messages d'erreur et de succès -->
        <?php if ($erreur): ?>
            <div class="error-box"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($erreur); ?></div>
        <?php endif; ?>

        <?php if ($succes): ?>
            <div class="success-box"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($succes); ?></div>
        <?php endif; ?>

        <?php if ($lien_demo): ?>
            <!-- Mode démo hackathon : aucun serveur SMTP n'est configuré en local,
                 on affiche donc directement le lien pour pouvoir tester le flux. -->
            <div class="success-box" style="margin-top:12px;word-break:break-all;">
                <i class="fa-solid fa-flask"></i> Mode démo (pas d'email configuré) — lien de réinitialisation :<br>
                <a href="<?php echo htmlspecialchars($lien_demo); ?>" style="color:#0ef;"><?php echo htmlspecialchars($lien_demo); ?></a>
            </div>
        <?php endif; ?>

        <form action="../../src/Action/traiter_mot_de_passe_oublie.php" method="post">
            
            <!-- Champ Email -->
            <div class="input-field">
                <input type="email" name="email" placeholder="ADRESSE EMAIL" required autocomplete="off">
            </div>

            <!-- Bouton d'envoi style Outline -->
            <button type="submit" class="btn-submit" style="margin-top: 10px;">ENVOYER LE LIEN</button>

            <!-- Pied de formulaire -->
            <div class="form-footer">
                <a href="connexion_eleve.php" class="create-account-link">Se connecter</a>
            </div>
        </form>
    </div>

</body>
</html>