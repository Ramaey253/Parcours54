<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';
require_once __DIR__ . '/../../src/ia.php';

require_login();
require_role(['conseiller']);
$u = user();

// Classes de l'établissement
$st = db()->prepare('SELECT * FROM classes WHERE id_etablissement=? ORDER BY niveau, nom');
$st->execute([$u['id_etablissement']]);
$toutes_classes = $st->fetchAll();

// Filtrer selon le périmètre du conseiller
$classes_autorisees = array_filter($toutes_classes, function($c) {
    return conseiller_peut_voir_classe($c['id']);
});
$classes_autorisees = array_values($classes_autorisees);

// Classe sélectionnée
$id_classe = isset($_GET['classe']) ? (int)$_GET['classe'] : ($classes_autorisees[0]['id'] ?? 0);
$classe_ok = $id_classe && conseiller_peut_voir_classe($id_classe);

// Élèves + dernière recommandation de la classe sélectionnée
$eleves = [];
$stats  = ['total' => 0, 'quiz_fait' => 0, 'par_filiere' => []];
if ($classe_ok) {
    $st2 = db()->prepare('
        SELECT u.id, u.prenom, u.nom,
               r.filiere, r.score, r.confiance, r.cree_le
        FROM utilisateurs u
        JOIN eleves e ON e.id_utilisateur = u.id
        LEFT JOIN (
            SELECT q.id_eleve,
                   r2.filiere, r2.score, r2.confiance, r2.cree_le
            FROM quiz q
            JOIN recommandations r2 ON r2.id_quiz = q.id
            WHERE r2.id = (
                SELECT MAX(r3.id) FROM recommandations r3
                JOIN quiz q3 ON q3.id = r3.id_quiz
                WHERE q3.id_eleve = q.id_eleve
            )
        ) r ON r.id_eleve = u.id
        WHERE e.id_classe = ?
        ORDER BY u.nom, u.prenom
    ');
    $st2->execute([$id_classe]);
    $eleves = $st2->fetchAll();

    $stats['total'] = count($eleves);
    foreach ($eleves as $el) {
        if ($el['filiere']) {
            $stats['quiz_fait']++;
            $f = $el['filiere'];
            $stats['par_filiere'][$f] = ($stats['par_filiere'][$f] ?? 0) + 1;
        }
    }
    arsort($stats['par_filiere']);
}

$synthese = $classe_ok ? synthese_cohorte($eleves) : '';

// Vue détail d'un élève
$id_detail = isset($_GET['detail']) ? (int)$_GET['detail'] : 0;
$detail = null;
$parents_eleve = [];
if ($id_detail && $classe_ok) {
    $st3 = db()->prepare('
        SELECT u.prenom, u.nom, r.*, q.niveau_scolaire
        FROM utilisateurs u
        JOIN eleves e ON e.id_utilisateur = u.id
        JOIN quiz q ON q.id_eleve = u.id
        JOIN recommandations r ON r.id_quiz = q.id
        WHERE u.id = ? AND e.id_classe = ?
        ORDER BY r.cree_le DESC LIMIT 1
    ');
    $st3->execute([$id_detail, $id_classe]);
    $detail = $st3->fetch();

    // Parent(s) lié(s) à cet élève, avec leur avis éventuel
    $st5 = db()->prepare('
        SELECT ut.prenom, ut.nom, ut.email, pe.lien, ap.avis_texte
        FROM parents_eleves pe
        JOIN utilisateurs ut ON ut.id = pe.id_parent
        LEFT JOIN avis_parents ap ON ap.id_parent = pe.id_parent AND ap.id_eleve = pe.id_eleve
        WHERE pe.id_eleve = ?
    ');
    $st5->execute([$id_detail]);
    $parents_eleve = $st5->fetchAll();
}

html_start('Mes classes');
?>
<div class="container-xl px-3">
  <div class="mb-4">
    <h1 class="h3">Bonjour <?= e($u['prenom']) ?></h1>
    <p class="text-muted">Suivi de tes classes et de l'orientation de tes élèves.</p>
  </div>

  <?php if (empty($classes_autorisees)): ?>
    <div class="alert alert-warning">
      Aucune classe ne t'est encore assignée. Contacte l'administrateur de l'établissement.
    </div>
  <?php else: ?>

    <!-- Sélecteur de classe -->
    <ul class="nav nav-pills mb-4 flex-wrap gap-2">
      <?php foreach ($classes_autorisees as $cl): ?>
      <li class="nav-item">
        <a class="nav-link <?= $cl['id'] === $id_classe ? 'active' : '' ?>"
           href="?classe=<?= $cl['id'] ?>">
          <i class="bi bi-people me-1"></i><?= e($cl['nom']) ?>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>

    <?php if (!$classe_ok): ?>
      <div class="alert alert-danger">Tu n'as pas accès à cette classe.</div>

    <?php elseif ($detail): ?>
      <!-- Vue individuelle d'un élève -->
      <div class="mb-3">
        <a href="?classe=<?= $id_classe ?>" class="btn btn-outline-violet btn-sm">
          <i class="bi bi-arrow-left me-1"></i>Retour à la classe
        </a>
      </div>
      <div class="card-pa gold mb-4">
        <h2 class="h5"><?= e($detail['prenom'] . ' ' . $detail['nom']) ?></h2>
        <div class="d-flex align-items-center gap-3 flex-wrap mt-2">
          <span class="badge-filiere"><?= e($detail['filiere']) ?></span>
          <span class="text-muted small">Score : <strong><?= (int)$detail['score'] ?>%</strong></span>
        </div>
      </div>
      <div class="row g-3">
        <?php
        $est_3e_detail = ($detail['niveau_scolaire'] ?? '') === '3e';
        $qdefs = $est_3e_detail ? [
          ['rep_q1','bi-compass',             'Pourquoi cette voie ?'],
          ['rep_q2','bi-book',                'Série précise conseillée'],
          ['rep_q3','bi-question-circle',     'Pourquoi cette série ?'],
          ['rep_q4','bi-graph-up-arrow',      'Matières à renforcer'],
          ['rep_q5','bi-briefcase',           'Débouchés de la voie'],
          ['rep_q6','bi-chat-heart',          'Message pour les parents'],
        ] : [
          ['rep_q1','bi-signpost-2',      'Que faire ?'],
          ['rep_q2','bi-clipboard-check', 'Le profil ?'],
          ['rep_q3','bi-geo-alt',         'Où commencer ?'],
          ['rep_q4','bi-list-check',      'Comment ?'],
          ['rep_q5','bi-briefcase',       'Débouchés ?'],
          ['rep_q6','bi-hourglass-split', 'Durée ?'],
          ['rep_q7','bi-heart',           'Appétence ?'],
        ];
        foreach ($qdefs as $i => [$key, $ico, $lbl]): ?>
        <div class="col-md-6">
          <div class="card-pa plain h-100">
            <div class="d-flex gap-2 align-items-start">
              <span class="q-num flex-shrink-0"><?= $i+1 ?></span>
              <div>
                <p class="small fw-bold text-muted mb-1">
                  <i class="bi <?= $ico ?> me-1"></i><?= e($lbl) ?>
                </p>
                <p class="mb-0 small"><?= e($detail[$key] ?? '') ?></p>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Feuille de route : court / moyen / long terme -->
      <h3 class="h6 mt-4 mb-3"><i class="bi bi-signpost-2 text-or me-1"></i>Feuille de route</h3>
      <?php
      $horizons_cons = [
        ['libelle' => '⏱ Court terme', 'cle' => 'fdr_court', 'couleur' => '#D9A441'],
        ['libelle' => '📅 Moyen terme', 'cle' => 'fdr_moyen', 'couleur' => '#5B2C8F'],
        ['libelle' => '🎯 Long terme',  'cle' => 'fdr_long',  'couleur' => '#1F9D55'],
      ];
      $au_moins_un_horizon = false;
      foreach ($horizons_cons as $h):
        $etapes_h = array_filter(array_map('trim', explode("\n", $detail[$h['cle']] ?? '')));
        if (empty($etapes_h)) continue;
        $au_moins_un_horizon = true;
      ?>
      <div class="mb-3">
        <span class="horizon-badge mb-2 d-inline-block"
              style="background:<?= $h['couleur'] ?>22;color:<?= $h['couleur'] ?>">
          <?= e($h['libelle']) ?>
        </span>
        <div class="roadmap">
          <?php foreach ($etapes_h as $etape): ?>
          <div class="roadmap-step"><p class="mb-0"><?= e($etape) ?></p></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$au_moins_un_horizon): ?>
        <p class="text-muted small">Aucune feuille de route disponible pour cet élève.</p>
      <?php endif; ?>

      <!-- Parent(s) de l'élève -->
      <h3 class="h6 mt-4 mb-3"><i class="bi bi-person-heart text-or me-1"></i>Parent(s) / tuteur</h3>
      <?php if (empty($parents_eleve)): ?>
        <p class="text-muted small">Aucun parent lié à cet élève pour l'instant.</p>
      <?php else: ?>
        <div class="row g-3 mb-3">
          <?php foreach ($parents_eleve as $p):
            $lien_lbl = ['pere' => 'Père', 'mere' => 'Mère', 'tuteur' => 'Tuteur/Tutrice'][$p['lien']] ?? 'Tuteur/Tutrice';
          ?>
          <div class="col-md-6">
            <div class="card-pa plain h-100">
              <p class="small fw-bold mb-1"><?= e($p['prenom'] . ' ' . $p['nom']) ?>
                <span class="badge bg-light text-dark ms-1"><?= e($lien_lbl) ?></span>
              </p>
              <p class="small text-muted mb-2">
                <i class="bi bi-envelope me-1"></i>
                <a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a>
              </p>
              <?php if (!empty($p['avis_texte'])): ?>
                <p class="small mb-0"><i class="bi bi-chat-quote text-or me-1"></i>
                  Avis du parent : « <?= e($p['avis_texte']) ?> »
                </p>
              <?php else: ?>
                <p class="small text-muted mb-0">Aucun avis enregistré par ce parent.</p>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <!-- Vue cohorte -->
      <?php if (!empty($synthese)): ?>
      <div class="card-pa gold mb-4">
        <p class="fw-bold small text-muted mb-2">
          <i class="bi bi-robot text-or me-1"></i>Synthèse de la classe
        </p>
        <p class="mb-0"><?= e($synthese) ?></p>
      </div>
      <?php endif; ?>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="card-stat">
            <div class="number"><?= $stats['total'] ?></div>
            <div class="label">Élèves</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card-stat">
            <div class="number"><?= $stats['quiz_fait'] ?></div>
            <div class="label">Quiz complétés</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card-stat">
            <div class="number"><?= $stats['total'] - $stats['quiz_fait'] ?></div>
            <div class="label">En attente</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card-stat">
            <div class="number"><?= count($stats['par_filiere']) ?></div>
            <div class="label">Filières différentes</div>
          </div>
        </div>
      </div>

      <?php if (!empty($stats['par_filiere'])): ?>
      <div class="card-pa plain mb-4">
        <h2 class="h6 mb-3"><i class="bi bi-bar-chart me-1 text-or"></i>Répartition par filière</h2>
        <?php foreach ($stats['par_filiere'] as $fil => $nb): ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between small mb-1">
            <span class="badge-filiere"><?= e($fil) ?></span>
            <span class="fw-bold"><?= $nb ?> élève<?= $nb > 1 ? 's' : '' ?></span>
          </div>
          <div class="progress" style="height:6px;border-radius:999px">
            <div class="progress-bar" style="width:<?= ($nb/$stats['quiz_fait'])*100 ?>%;background:var(--or-grad)"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Tableau des élèves -->
      <div class="table-pa">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>Élève</th>
              <th>Filière recommandée</th>
              <th>Score</th>
              <th>Date</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($eleves as $el): ?>
            <tr>
              <td class="fw-semibold"><?= e($el['prenom'] . ' ' . $el['nom']) ?></td>
              <td>
                <?php if ($el['filiere']): ?>
                  <span class="badge-filiere"><?= e($el['filiere']) ?></span>
                <?php else: ?>
                  <span class="text-muted small">Quiz non complété</span>
                <?php endif; ?>
              </td>
              <td><?= $el['score'] !== null ? (int)$el['score'].'%' : '—' ?></td>
              <td class="small text-muted">
                <?= $el['cree_le'] ? date('d/m/Y', strtotime($el['cree_le'])) : '—' ?>
              </td>
              <td>
                <?php if ($el['filiere']): ?>
                <a href="?classe=<?= $id_classe ?>&detail=<?= $el['id'] ?>"
                   class="btn btn-outline-violet btn-sm">
                  <i class="bi bi-eye me-1"></i>Détail
                </a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($eleves)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Aucun élève dans cette classe.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php html_end(); ?>
