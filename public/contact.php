<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact - ParcoursAvenir</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/about_contact.css">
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
      <div class="contact_grid">
        <div class="contact_info reveal">
          <h2>Contactez <span class="accent">L'Équipe</span></h2>
          <p>Une question sur la plateforme ou besoin d'aide pour inscrire votre établissement au Cameroun ? Nous sommes à votre écoute.</p>
        </div>
        <div class="contact_form_container reveal">
          <form class="contact_form">
            <div class="input_group">
              <label for="name">Nom Complet</label>
              <input type="text" id="name" placeholder="Ex: Jean Paul Mballa" required>
            </div>
            <div class="input_group">
              <label for="email">Adresse Email</label>
              <input type="email" id="email" placeholder="Ex: direction@etablissement.cm" required>
            </div>
            <div class="input_group">
              <label for="message">Message</label>
              <textarea id="message" placeholder="Votre message ou demande d'assistance ici..." required></textarea>
            </div>
            <button type="submit" class="btn_send">Envoyer la demande</button>
          </form>
        </div>
      </div>
    </div>
  </main>

  <script>
    window.addEventListener('scroll', reveal);
    function reveal() {
      var reveals = document.querySelectorAll('.reveal');
      for (var i = 0; i < reveals.length; i++) {
        var windowHeight = window.innerHeight;
        var revealTop = reveals[i].getBoundingClientRect().top;
        var revealPoint = 150;
        if (revealTop < windowHeight - revealPoint) {
          reveals[i].classList.add('active');
        }
      }
    }
    reveal();

    document.querySelector('.contact_form').addEventListener('submit', function(e) {
      e.preventDefault();
      alert('Votre message a bien été transmis à l\'équipe ParcoursAvenir !');
      this.reset();
    });
  </script>
</body>
</html>