<?php
// Réécrit par Claude pour s'aligner sur src/auth.php (require_login/require_role)
// au lieu de session à plat ($_SESSION['user_role']).
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';

require_login();
require_role(['admin']);

// Le code établissement est déposé en session par traiter_inscription.php
// uniquement au moment de la création (pour ne pas être ré-affiché indéfiniment).
$code_etablissement = $_SESSION['code_etablissement_cree'] ?? null;
unset($_SESSION['code_etablissement_cree']);

if (!$code_etablissement) {
    // Si l'admin recharge cette page plus tard (le code a déjà été consommé),
    // on le renvoie simplement vers son tableau de bord habituel.
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inscription Réussie - ParcoursAvenir</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/about_contact.css">
  <style>
    .success_container {
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
    }
    .success_card {
      background: rgba(44, 71, 102, 0.4);
      border: 1px solid rgba(0, 238, 255, 0.3);
      padding: 40px;
      border-radius: 20px;
      max-width: 600px;
      width: 100%;
      text-align: center;
      box-shadow: 0 0 30px rgba(0, 238, 255, 0.15);
    }
    .success_icon {
      font-size: 60px;
      color: var(--accent-color);
      text-shadow: 0 0 20px rgba(0, 238, 255, 0.6);
      margin-bottom: 20px;
    }
    .code_display {
      background: var(--primary-bg);
      border: 2px dashed var(--avenir-color);
      color: #fff;
      font-family: 'Futura LT', 'Poppins', sans-serif;
      font-size: 32px;
      font-weight: 800;
      letter-spacing: 2px;
      padding: 15px;
      border-radius: 10px;
      margin: 25px 0;
      text-shadow: 0 0 10px rgba(189, 0, 255, 0.4);
      display: inline-block;
      width: 100%;
      max-width: 300px;
    }
  </style>
</head>
<body>

  <div class="success_container">
    <div class="success_card reveal active">
      <div class="success_icon">
        <i class="fa-solid fa-circle-check"></i>
      </div>
      <h1 style="font-size: 28px; font-weight: 800; margin-bottom: 10px;">Établissement Enregistré !</h1>
      <p style="color: var(--text-secondary); line-height: 1.6;">
        Félicitations, votre établissement et votre compte <strong>Admin École</strong> ont été créés avec succès.
      </p>
      
      <p style="margin-top: 25px; font-size: 14px;">Voici votre code établissement unique généré par le système :</p>
      <div class="code_display"><?php echo htmlspecialchars($code_etablissement); ?></div>
      
      <p style="color: var(--text-secondary); font-size: 13px; margin-bottom: 30px;">
        <i class="fa-solid fa-triangle-exclamation" style="color: var(--accent-color);"></i> Notez bien ce code. Il sera demandé aux élèves et aux parents lors de leur inscription pour les lier automatiquement à votre école.
      </p>

      <a href="dashboard.php" class="btn_send" style="text-decoration: none; display: inline-block; width: auto; padding: 12px 35px;">
        Accéder au Tableau de Bord <i class="fa-solid fa-arrow-right" style="margin-left: 10px;"></i>
      </a>
    </div>
  </div>

</body>
</html>