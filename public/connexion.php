<?php
define('PA_APP', true);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

// Déjà connecté → rediriger
if (user()) { redirect('/index.php'); }

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mdp'] ?? '';

    if ($email === '' || $mdp === '') {
        $erreur = 'Merci de remplir l\'e-mail et le mot de passe.';
    } elseif (auth_login($email, $mdp)) {
        $u = user();
        $routes = [
            'admin'      => '/admin/dashboard.php',
            'eleve'      => '/eleve/quiz.php',
            'parent'     => '/parent/dashboard.php',
            'conseiller' => '/conseiller/dashboard.php',
        ];
        redirect($routes[$u['role']] ?? '/index.php');
    } else {
        $erreur = 'E-mail ou mot de passe incorrect.';
    }
}

html_start('Connexion');
?>
<div class="login-wrap">
  <div class="container px-3">
    <div class="login-card">
      <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/index.php" style="display:inline-block;margin-bottom:0.5rem;">
          <span class="pa-logo-mark mb-2" style="width:48px;height:48px;border-radius:12px;"></span>
        </a>
        <h1 class="h3 mb-1">Connexion</h1>
        <p class="text-muted small">Accède à ton espace ParcoursAvenir</p>
      </div>
      <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-sm btn-outline-secondary text-decoration-none">
          <i class="bi bi-house-fill me-1"></i>Retour à l'accueil
        </a>
      </div>

      <?php if ($erreur): ?>
      <div class="alert alert-danger d-flex gap-2 align-items-center">
        <i class="bi bi-exclamation-triangle-fill"></i><?= e($erreur) ?>
      </div>
      <?php endif; ?>

      <form method="post" action="<?= BASE_URL ?>/connexion.php">
        <div class="mb-3">
          <label class="form-label fw-semibold" for="email">Adresse e-mail</label>
          <input type="email" class="form-control form-control-lg"
                 id="email" name="email"
                 value="<?= e($_POST['email'] ?? '') ?>"
                 placeholder="toi@exemple.com" required autofocus>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold" for="mdp">Mot de passe</label>
          <div class="input-group-password">
            <input type="password" class="form-control form-control-lg password-field"
                   id="mdp" name="mdp" placeholder="••••••••" required>
            <button type="button" class="btn-password-toggle" aria-label="Afficher le mot de passe" title="Afficher le mot de passe">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-violet btn-lg w-100">
          <i class="bi bi-box-arrow-in-right me-1"></i>Se connecter
        </button>
      </form>

      <hr class="my-4">
      <p class="small text-muted text-center mb-0">
        <strong>Comptes démo</strong> — mot de passe&nbsp;: <code>demo1234</code><br>
        <span class="text-violet">admin@lby.cm</span> ·
        <span class="text-violet">sandrine@example.com</span> ·
        <span class="text-violet">parent@example.com</span> ·
        <span class="text-violet">conseiller@lby.cm</span>
      </p>
    </div>
  </div>
</div>
<?php html_end(); ?>
