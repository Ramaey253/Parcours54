<?php
session_start();

// Récupération des erreurs et des anciennes saisies s'il y en a
$erreur = $_SESSION['erreur_inscription'] ?? null;
$inputs = $_SESSION['form_inputs'] ?? [];

// On efface l'erreur pour qu'elle ne réapparaisse pas au rafraîchissement
unset($_SESSION['erreur_inscription']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inscrire une École - ParcoursAvenir</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/about_contact.css">
  <style>
    .form_section_title {
      font-size: 16px;
      color: var(--accent-color);
      margin-top: 20px;
      margin-bottom: 10px;
      border-bottom: 1px solid rgba(0, 238, 255, 0.2);
      padding-bottom: 5px;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    .grid_2_colonnes {
    display: grid;
    grid-template-columns: repeat(2, 1fr); /* 50% chacun */
    gap: 20px; /* Espace entre les deux champs */
    width: 100%;
    }
    input[name="prenom_admin"], 
    input[name="region"], input[name="ville"], 
    input[name="nom_admin"]{
      max-width: 250px;
      width: 100%;
    }
    /* Style du message d'erreur rouge/néon */
    .alert_box {
      background: rgba(255, 74, 74, 0.1);
      border: 1px solid #ff4a4a;
      box-shadow: 0 0 10px rgba(255, 74, 74, 0.2);
      color: #ff9e9e;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-size: 14px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    @media (max-width: 576px) {
      .grid_2_colonnes { grid-template-columns: 1fr; }
      input[name="prenom_admin"], input[name="region"] { max-width: 100%; }
    }
  </style>
</head>
<body>
<header class="barre_navigation">
    <div class="logo"><a href="index.php" style="text-decoration:none; color:inherit;">ParcoursAvenir</a></div>

    <div class="menu_toggle" id="menu_toggle">
      <span></span>
      <span></span>
      <span></span>
    </div>

    <nav id="nav_menu">
      <a href="about.php">À propos de nous</a>
      <a href="contact.php">Contact</a>

      <div class="nav_buttons">
        <button class="btn_connexion"><a href="connexion.php">Se connecter</a></button>
        <button class="btn_inscrire_eleve" style="background: transparent; border: 1px solid #0ef; border-radius: 5px; padding: 8px 20px; margin-right: 10px;">
          <a href="eleve/inscription_eleve.php" style="color: #0ef; text-decoration: none;margin: 0;display: block;">Espace Élève</a>
        </button>
        <button class="btn_inscrire"><a href="inscription_ecole.php">Inscrire une école</a></button>
      </div>
    </nav>
  </header>


  <main class="page_content contact_page">
    <div class="container main_container">
      <div class="contact_grid" style="align-items: flex-start;">
        
        <div class="contact_info reveal active">
          <h2>Rejoignez <br><span class="accent">Parcours<span class="logo_avenir">Avenir</span></span></h2>
          <p style="margin-top: 20px;">
            Déployez la plateforme au sein de votre établissement scolaire. En complétant ce formulaire, vous recevrez un <strong>code unique</strong> et votre compte <strong>Administrateur</strong>.
          </p>
        </div>

        <div class="contact_form_container reveal active" style="max-width: 100%; width: 100%;">
          
          <?php if ($erreur): ?>
            <div class="alert_box">
              <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
              <span><?php echo htmlspecialchars($erreur); ?></span>
            </div>
          <?php endif; ?>

          <form class="contact_form" action="../src/Action/traiter_inscription.php" method="POST">
            
            <div class="form_section_title"><i class="fa-solid fa-school"></i> L'Établissement</div>
            
            <div class="input_group">
              <label for="nom_ecole">Nom de l'établissement</label>
              <input type="text" id="nom_ecole" name="nom_ecole" placeholder="Ex: Lycée Bilingue de Yaoundé" value="<?php echo htmlspecialchars($inputs['nom_ecole'] ?? ''); ?>" required>
            </div>

            <div class="grid_2_colonnes">
              <div class="input_group">
                <label for="ville">Ville</label>
                <input type="text" id="ville" name="ville" placeholder="Ex: Yaoundé" value="<?php echo htmlspecialchars($inputs['ville'] ?? ''); ?>" required>
              </div>
              <div class="input_group">
                <label for="region">Région</label>
                <input type="text" id="region" name="region" placeholder="Ex: Centre" value="<?php echo htmlspecialchars($inputs['region'] ?? ''); ?>" required>
              </div>
            </div>

            <div class="form_section_title"><i class="fa-solid fa-user-shield"></i> Compte Responsable (Admin)</div>
            
            <div class="grid_2_colonnes">
              <div class="input_group">
                <label for="nom_admin">Nom</label>
                <input type="text" id="nom_admin" name="nom_admin" placeholder="Ex: Mballa" value="<?php echo htmlspecialchars($inputs['nom_admin'] ?? ''); ?>" required>
              </div>
              <div class="input_group">
                <label for="prenom_admin">Prénom</label>
                <input type="text" id="prenom_admin" name="prenom_admin" placeholder="Ex: Jean" value="<?php echo htmlspecialchars($inputs['prenom_admin'] ?? ''); ?>" required>
              </div>
            </div>

            <div class="input_group">
              <label for="email_admin">Adresse Email Professionnelle</label>
              <input type="email" id="email_admin" name="email_admin" placeholder="Ex: admin@lby.cm" value="<?php echo htmlspecialchars($inputs['email_admin'] ?? ''); ?>" required>
            </div>

            <div class="input_group">
              <label for="password_admin">Mot de passe du compte</label>
              <input type="password" id="password_admin" name="password_admin" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn_send" style="margin-top: 15px;">
              <i class="fa-solid fa-clipboard-check"></i> Finaliser l'inscription de l'école
            </button>
          </form>
        </div>

      </div>
    </div>
  </main>

  <script>
    const menuToggle = document.getElementById('menu_toggle');
    const navMenu = document.getElementById('nav_menu');
    if(menuToggle && navMenu) {
        menuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            menuToggle.classList.toggle('active');
        });
    }
  </script>
</body>
</html>