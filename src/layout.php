<?php
// ================================================================
// src/layout.php — En-tête, navigation, pied de page
// ================================================================
if (!defined('PA_APP')) die('Accès interdit');

function html_start(string $titre, bool $avec_sidebar = false): void {
    $u = user();
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titre) ?> — ParcoursAvenir</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-pa sticky-top">
  <div class="container-xl px-3">
    <a class="navbar-brand" href="<?= BASE_URL ?>/index.php">
      <span class="pa-logo-mark"></span>
      <span>Parcours<span class="text-or">Avenir</span></span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
            data-bs-target="#nav" aria-label="Menu">
      <i class="bi bi-list fs-4"></i>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <?php if (!$u): ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= BASE_URL ?>/about.php">À propos</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?= BASE_URL ?>/contact.php">Contact</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?= BASE_URL ?>/inscription_ecole.php">Inscrire mon école</a>
          </li>
          <li class="nav-item">
            <a class="btn btn-violet btn-sm px-3" href="<?= BASE_URL ?>/connexion.php">
              <i class="bi bi-box-arrow-in-right me-1"></i>Se connecter
            </a>
          </li>
        <?php else: ?>
          <?php nav_links($u['role']); ?>
          <li class="nav-item dropdown ms-lg-2">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 py-1"
               href="#" data-bs-toggle="dropdown">
              <span class="avatar"><?= e(mb_substr($u['prenom'],0,1).mb_substr($u['nom'],0,1)) ?></span>
              <span class="d-none d-lg-inline"><?= e($u['prenom']) ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
              <li><span class="dropdown-item-text small text-muted"><?= role_label($u['role']) ?></span></li>
              <li><hr class="dropdown-divider my-1"></li>
              <li>
                <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/deconnexion.php">
                  <i class="bi bi-box-arrow-right me-2"></i>Déconnexion
                </a>
              </li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="py-4 py-lg-5">
<?php
}

function nav_links(string $role): void {
    $base = BASE_URL;
    $menus = [
        'eleve' => [
            ['/eleve/quiz.php',          'bi-clipboard-check', 'Mon quiz'],
            ['/eleve/resultats.php',     'bi-graph-up-arrow',  'Résultats'],
            ['/eleve/feuille_route.php', 'bi-signpost-2',      'Ma feuille de route'],
            ['/eleve/mes_notes.php',     'bi-clipboard-data',  'Mes notes'],
            ['/eleve/chatbot.php',       'bi-robot',           'Coach IA'],

        ],
        'parent' => [
            ['/parent/dashboard.php', 'bi-person-heart', 'Mon enfant'],
        ],
        'conseiller' => [
            ['/conseiller/dashboard.php', 'bi-people', 'Mes classes'],
        ],
        'admin' => [
            ['/admin/dashboard.php',   'bi-speedometer2',  'Tableau de bord'],
            ['/admin/classes.php',     'bi-collection',    'Classes'],
            ['/admin/conseillers.php', 'bi-person-badge',  'Conseillers'],
            ['/admin/eleves.php',      'bi-mortarboard',   'Élèves'],
        ],
    ];
    foreach ($menus[$role] ?? [] as [$url, $ico, $label]) {
        $actif = (str_ends_with($_SERVER['SCRIPT_NAME'], parse_url($url, PHP_URL_PATH))) ? 'active' : '';
        echo "<li class='nav-item'>"
           . "<a class='nav-link $actif' href='{$base}{$url}'>"
           . "<i class='bi {$ico} me-1'></i>{$label}"
           . "</a></li>";
    }
}

function html_end(): void { ?>
</main>

<footer class="footer-pa py-4 mt-5">
  <div class="container text-center small text-muted">
    <strong>ParcoursAvenir</strong> — Plateforme d'orientation IA pour les élèves camerounais<br>
    EdTech Day Yaoundé 2026 — Concours A — ENS Yaoundé I
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
<?php
}

// ----------------------------------------------------------------
// HELPERS
// ----------------------------------------------------------------

// Échappe le HTML (protection XSS — TOUJOURS utiliser pour afficher
// du texte venant d'un utilisateur ou de la base de données)
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function safe_text($value): string {
    if (is_array($value)) {
        return implode("\n", array_map('safe_text', $value));
    }
    return (string)$value;
}

function role_label(string $role): string {
    return ['admin' => 'Administrateur', 'eleve' => 'Élève',
            'parent' => 'Parent / Tuteur', 'conseiller' => 'Conseiller d\'orientation'][$role] ?? $role;
}

function alert(string $msg, string $type = 'info'): void {
    echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">'
       . e($msg)
       . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function redirect(string $path): void {
    header('Location: ' . BASE_URL . $path);
    exit;
}
