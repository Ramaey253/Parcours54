<?php
define('PA_APP', true);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

// Si déjà connecté → tableau de bord
$u = user();
if ($u) {
    $routes = [
        'admin'       => '/admin/dashboard.php',
        'eleve'       => '/eleve/quiz.php',
        'parent'      => '/parent/dashboard.php',
        'conseiller'  => '/conseiller/dashboard.php',
    ];
    redirect($routes[$u['role']] ?? '/index.php');
}

html_start('Accueil');
?>

<!-- HERO -->
<section class="hero">
  <div class="container-xl px-3">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="badge-tag"><i class="bi bi-stars me-1"></i>EdTech Day Yaoundé 2026</span>
        <h1 class="display-5 fw-bold mb-3">
          Ton orientation,<br>construite <span style="color:var(--or)">avec toi</span>.
        </h1>
        <p class="lead mb-4">
          ParcoursAvenir utilise l'intelligence artificielle pour guider chaque élève
          camerounais vers la filière qui lui correspond vraiment — avec son parent
          et son conseiller à ses côtés.
        </p>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?= BASE_URL ?>/connexion.php" class="btn btn-or btn-lg px-4">
            <i class="bi bi-box-arrow-in-right me-1"></i>Commencer
          </a>
          <a href="#questions" class="btn btn-outline-violet btn-lg px-4"
             style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.5);color:#fff;">
            <i class="bi bi-chevron-down me-1"></i>Découvrir
          </a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="row g-3">
          <?php foreach ([
            ['bi-mortarboard', 'Élève', 'Quiz de profilage, recommandation IA personnalisée, feuille de route en 3 horizons'],
            ['bi-person-heart', 'Parent', 'Suivi de la progression de votre enfant, avec un résumé adapté à vos préoccupations'],
            ['bi-person-badge', 'Conseiller', 'Vue d\'ensemble par classe et suivi individuel de chaque élève'],
          ] as [$ico, $titre, $desc]): ?>
          <div class="col-12">
            <div class="d-flex gap-3 align-items-start p-3 rounded-3"
                 style="background:rgba(255,255,255,.12)">
              <i class="bi <?= $ico ?> fs-3 flex-shrink-0" style="color:var(--or)"></i>
              <div>
                <p class="fw-bold mb-0 text-white"><?= $titre ?></p>
                <p class="small mb-0" style="color:rgba(255,255,255,.8)"><?= $desc ?></p>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 7 QUESTIONS -->
<section id="questions" class="container-xl px-3 py-5">
  <div class="text-center mb-4">
    <h2 class="h2">7 questions, une démarche claire</h2>
    <p class="text-muted">L'IA répond aux vraies questions que se pose chaque élève.</p>
  </div>
  <div class="row g-3">
    <?php
    $q = [
      ['bi-signpost-2',      '01', 'Que vais-je faire pour assurer mon avenir ?'],
      ['bi-clipboard-check', '02', 'Ai-je le profil ? Quelles sont mes chances ?'],
      ['bi-geo-alt',         '03', 'Où commencer ?'],
      ['bi-list-check',      '04', 'Comment commencer ?'],
      ['bi-briefcase',       '05', 'Quels sont les débouchés ?'],
      ['bi-hourglass-split', '06', 'Quel temps cela demande-t-il ?'],
      ['bi-heart',           '07', 'Est-ce que cela me plaît réellement ?'],
    ];
    foreach ($q as [$ico, $num, $txt]): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card-pa h-100 d-flex gap-3 align-items-start">
        <i class="bi <?= $ico ?> fs-2 text-or flex-shrink-0"></i>
        <div>
          <span class="text-muted small fw-bold">Question <?= $num ?></span>
          <p class="fw-semibold mb-0"><?= e($txt) ?></p>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- CTA FINAL -->
<section class="container-xl px-3 pb-5">
  <div class="card-pa gold text-center py-5">
    <h3 class="mb-3">Prêt à construire ton avenir ?</h3>
    <a href="<?= BASE_URL ?>/connexion.php" class="btn btn-violet btn-lg px-5">
      <i class="bi bi-rocket-takeoff me-1"></i>Démarrer maintenant
    </a>
  </div>
</section>

<?php html_end(); ?>
