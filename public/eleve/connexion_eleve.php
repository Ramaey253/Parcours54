<?php
session_start();
$erreur = $_SESSION['erreur_connexion'] ?? null;
unset($_SESSION['erreur_connexion']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Élève - ParcoursAvenir</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style_connexion_eleve_theme.css">
</head>
<body>

    <a href="../index.php" class="btn-retour"><i class="fa-solid fa-arrow-left"></i> Retour</a>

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

    <div class="login-box">
        
        <div class="avatar-container">
            <div class="avatar-gradient-border">
                <div class="avatar-inner">
                    <i class="fa-solid fa-user-astronaut"></i>
                </div>
            </div>
        </div>

        <h2 class="login-title">CONNEXION</h2>
        <p class="login-subtitle">BIENVENUE</p>

        <?php if ($erreur): ?>
            <div class="error-box"><?php echo htmlspecialchars($erreur); ?></div>
        <?php endif; ?>

        <form action="../connexion.php" method="post">
            
            <div class="input-field">
                <input type="email" name="email" placeholder="ADRESSE EMAIL" required>
            </div>

            <div class="input-field">
                <input type="password" name="mdp" placeholder="MOT DE PASSE" required>
            </div>

            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember">
                    <span class="custom-check"><i class="fa-solid fa-check"></i></span>
                    Se souvenir de moi
                </label>
                <a href="mot_de_passe_oublie.php" class="forgot-pass">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn-submit">SE CONNECTER</button>

            <div class="form-footer">
                <a href="inscription_eleve.php" class="create-account-link">Créer un compte</a>
            </div>
        </form>
    </div>

</body>
</html>