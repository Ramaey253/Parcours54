<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';

require_login();
require_role(['eleve']);
$u = user();

// Récupérer la recommandation (session ou BDD)
$reco = $_SESSION['derniere_reco'] ?? null;
$niveau_scolaire = $reco['reponses']['niveau_scolaire'] ?? null;

if (!$reco) {
    $st = db()->prepare('
        SELECT r.fdr_court, r.fdr_moyen, r.fdr_long, r.filiere, r.score, r.confiance,
               r.rep_q1, r.rep_q2, r.rep_q3, r.rep_q4, r.rep_q5, r.rep_q6, r.rep_q7,
               q.niveau_scolaire
        FROM recommandations r
        JOIN quiz q ON q.id = r.id_quiz
        WHERE q.id_eleve = ?
        ORDER BY r.cree_le DESC LIMIT 1
    ');
    $st->execute([$u['id']]);
    $row = $st->fetch();
    if ($row) {
        $niveau_scolaire = $row['niveau_scolaire'];
        $reco = [
            'filiere'   => $row['filiere'],
            'score'     => $row['score'],
            'confiance' => $row['confiance'],
            'reponses'  => [
                'q1' => $row['rep_q1'], 'q2' => $row['rep_q2'],
                'q3' => $row['rep_q3'], 'q4' => $row['rep_q4'],
                'q5' => $row['rep_q5'], 'q6' => $row['rep_q6'],
                'q7' => $row['rep_q7'],
                'fdr_court' => $row['fdr_court'],
                'fdr_moyen' => $row['fdr_moyen'],
                'fdr_long'  => $row['fdr_long'],
            ],
        ];
    }
}

// En 3e, l'accompagnement se limite à l'orientation vers la bonne série
// (voir resultats.php → "Tes 3 voies possibles après la 3e"). La feuille
// de route détaillée sur 3 horizons n'a de sens qu'à partir du choix de
// filière post-bac (2nde/1ère/Terminale/bachelier).
if ($niveau_scolaire === '3e') {
    header('Location: ' . BASE_URL . '/eleve/resultats.php');
    exit;
}

html_start('Ma feuille de route');
?>
<div class="container-xl px-3" style="max-width:820px">

  <div class="mb-4">
    <h1 class="h3">Ta feuille de route</h1>
    <?php if ($reco): ?>
    <p class="text-muted">
      Vers&nbsp;<strong><?= e($reco['filiere']) ?></strong> — plan d'action en 3 horizons.
    </p>
    <?php if (!empty($reco['serie_recommandee'])): ?>
    <p class="small text-muted mb-0">
      Série conseillée : <strong><?= e($reco['serie_recommandee']) ?></strong>
    </p>
    <?php endif; ?>
    <?php endif; ?>
  </div>

  <?php if (!$reco): ?>
    <div class="card-pa plain text-center py-5">
      <i class="bi bi-map fs-1 text-muted mb-3 d-block"></i>
      <h3 class="h5">Aucune feuille de route disponible</h3>
      <p class="text-muted">Complète d'abord ton quiz de profilage.</p>
      <a href="<?= BASE_URL ?>/eleve/quiz.php" class="btn btn-violet mt-2">
        <i class="bi bi-clipboard-check me-1"></i>Faire le quiz
      </a>
    </div>
  <?php else:
    $horizons = [
      'court_terme' => [
        'libelle' => '⏱ Court terme — 1 à 3 mois',
        'cle'     => 'fdr_court',
        'couleur' => '#D9A441',
      ],
      'moyen_terme' => [
        'libelle' => '📅 Moyen terme — environ 1 an',
        'cle'     => 'fdr_moyen',
        'couleur' => '#5B2C8F',
      ],
      'long_terme' => [
        'libelle' => '🎯 Long terme — durée des études',
        'cle'     => 'fdr_long',
        'couleur' => '#1F9D55',
      ],
    ];
    foreach ($horizons as $h):
      $texte = trim($reco[$h['cle']] ?? '');
      $etapes = array_filter(array_map('trim', explode("\n", $texte)));
  ?>
    <div class="mb-5">
      <span class="horizon-badge mb-3 d-inline-block"
            style="background:<?= $h['couleur'] ?>22;color:<?= $h['couleur'] ?>">
        <?= e($h['libelle']) ?>
      </span>
      <div class="roadmap">
        <?php if ($etapes): ?>
          <?php foreach ($etapes as $etape): ?>
          <div class="roadmap-step">
            <p class="mb-0"><?= e($etape) ?></p>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="roadmap-step">
            <p class="mb-0 text-muted">Informations générées par l'IA à venir.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>

    <!-- Partage avec parent -->
    <div class="card-pa gold text-center py-4 mt-2">
      <i class="bi bi-person-heart fs-2 text-or mb-2 d-block"></i>
      <p class="fw-semibold mb-1">Cette feuille de route est aussi visible par ton parent</p>
      <p class="text-muted small mb-0">
        Pour l'inviter, demande-lui de s'inscrire avec le code établissement de ton école.
      </p>
    </div>

  <?php endif; ?>
</div>
<?php html_end(); ?>
