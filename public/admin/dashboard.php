<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';

require_login();
require_role(['admin']);
$u = user();
$id_etab = $u['id_etablissement'];

// Statistiques globales
$stats = [];
foreach ([
    'nb_classes'     => 'SELECT COUNT(*) FROM classes WHERE id_etablissement=?',
    'nb_eleves'      => 'SELECT COUNT(*) FROM utilisateurs WHERE id_etablissement=? AND role="eleve"',
    'nb_conseillers' => 'SELECT COUNT(*) FROM utilisateurs WHERE id_etablissement=? AND role="conseiller"',
    'nb_quiz'        => 'SELECT COUNT(DISTINCT q.id_eleve) FROM quiz q JOIN utilisateurs u ON u.id=q.id_eleve WHERE u.id_etablissement=?',
] as $key => $sql) {
    $st = db()->prepare($sql);
    $st->execute([$id_etab]);
    $stats[$key] = $st->fetchColumn();
}

html_start('Tableau de bord');
?>
<div class="container-xl px-3">
  <div class="mb-4">
    <h1 class="h3">Tableau de bord</h1>
    <p class="text-muted">Vue d'ensemble de ton établissement.</p>
  </div>

  <!-- Statistiques -->
  <div class="row g-3 mb-5">
    <?php foreach ([
      [$stats['nb_eleves'],      'bi-mortarboard',   'Élèves inscrits'],
      [$stats['nb_classes'],     'bi-collection',    'Classes'],
      [$stats['nb_conseillers'], 'bi-person-badge',  'Conseillers'],
      [$stats['nb_quiz'],        'bi-clipboard-check','Quiz complétés'],
    ] as [$val, $ico, $lbl]): ?>
    <div class="col-6 col-md-3">
      <div class="card-stat">
        <i class="bi <?= $ico ?> fs-2 mb-2 d-block" style="color:var(--violet)"></i>
        <div class="number"><?= (int)$val ?></div>
        <div class="label"><?= e($lbl) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Raccourcis -->
  <div class="row g-4">
    <?php foreach ([
      ['/admin/eleves.php',      'bi-mortarboard',  'Gérer les élèves',     'Inscrire, modifier ou consulter les profils élèves.'],
      ['/admin/classes.php',     'bi-collection',   'Gérer les classes',    'Ajouter des classes et gérer l\'organisation scolaire.'],
      ['/admin/conseillers.php', 'bi-person-badge', 'Gérer les conseillers','Créer des comptes et définir le périmètre d\'accès.'],
    ] as [$url, $ico, $titre, $desc]): ?>
    <div class="col-md-4">
      <div class="card-pa h-100">
        <i class="bi <?= $ico ?> fs-2 text-or mb-3 d-block"></i>
        <h2 class="h5"><?= e($titre) ?></h2>
        <p class="text-muted small"><?= e($desc) ?></p>
        <a href="<?= BASE_URL . $url ?>" class="btn btn-outline-violet btn-sm mt-auto">
          Accéder <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php html_end(); ?>
