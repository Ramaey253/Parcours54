<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>À propos - ParcoursAvenir</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* Styles spécifiques pour la page À propos et l'équipe */
    .about_container {
      padding: 120px 20px 60px 20px;
      max-width: 1200px;
      margin: 0 auto;
    }
    .team_section {
      margin-top: 60px;
      text-align: center;
    }
    .team_grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 30px;
      margin-top: 40px;
    }
    .team_member {
      background: rgba(44, 71, 102, 0.2);
      border: 1px solid rgba(255, 255, 255, 0.05);
      border-radius: 15px;
      padding: 25px 15px;
      transition: all 0.3s ease;
      text-align: center;
    }
    .team_member:hover {
      border-color: var(--accent-color);
      box-shadow: 0 0 20px rgba(0, 238, 255, 0.2);
      transform: translateY(-5px);
    }
    .member_avatar {
      width: 110px;
      height: 110px;
      border-radius: 50%;
      border: 2px solid var(--accent-color);
      box-shadow: 0 0 15px rgba(0, 238, 255, 0.3);
      object-fit: cover;
      margin-bottom: 15px;
    }
    .member_name {
      font-size: 1.2em;
      font-weight: 700;
      color: #fff;
      letter-spacing: 1px;
      margin-bottom: 5px;
    }
    .member_role {
      font-size: 0.85em;
      color: var(--accent-color);
      text-transform: uppercase;
      font-weight: 500;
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


  <main class="about_container">
    
    <section style="text-align: center; margin-bottom: 40px;">
      <h2 style="font-size: 2.5em; font-weight: 800;">Notre <span class="accent">Vision</span></h2>
      <p style="color: var(--text-secondary); max-width: 700px; margin: 20px auto 0 auto; line-height: 1.6;">
        ParcoursAvenir est une plateforme innovante dédiée à l'accompagnement et à l'orientation académique des élèves. Grâce à un couplage unique entre bilans méthodologiques et technologies d'analyse assistées par IA, nous aidons la jeunesse à tracer sa feuille de route vers le succès professionnel.
      </p>
    </section>

    <section class="team_section">
      <h2 style="font-size: 2.2em; font-weight: 800;">L'Équipe <span class="accent">ParcourAvenir</span></h2>
      <p style="color: var(--text-secondary); font-size: 0.95em;">Les esprits passionnés derrière le projet</p>
      
      <div class="team_grid">
        
        <div class="team_member reveal active">
          <img src="assets/img/fomo.jpg" alt="Photo de FOMO" class="member_avatar">
          <div class="member_name">FOMO</div>
          <div class="member_role">Lead Developer</div>
        </div>

        <div class="team_member reveal active">
          <img src="assets/img/abe.jpeg" alt="Photo de ABE" class="member_avatar">
          <div class="member_name">ABE</div>
          <div class="member_role">Product Manager</div>
        </div>

        <div class="team_member reveal active">
          <img src="assets/img/hachley.jpeg" alt="Photo de HACHLEY" class="member_avatar">
          <div class="member_name">HACHLEY</div>
          <div class="member_role">IA Engineer</div>
        </div>

        <div class="team_member reveal active">
          <img src="assets/img/alex.jpeg" alt="Photo de ALEX" class="member_avatar">
          <div class="member_name">ALEX</div>
          <div class="member_role">UI/UX Designer</div>
        </div>

        <div class="team_member reveal active">
          <img src="assets/img/myris.jpeg" alt="Photo de MIRYS" class="member_avatar">
          <div class="member_name">MYRICE</div>
          <div class="member_role">QA Specialist</div>
        </div>

      </div>
    </section>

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