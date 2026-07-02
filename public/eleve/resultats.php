<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';

require_login();
require_role(['eleve']);
$u = user();

$reco = $_SESSION['derniere_reco'] ?? null;

if (!$reco) {
    $st = db()->prepare('
        SELECT r.*, q.niveau_scolaire
        FROM recommandations r
        JOIN quiz q ON q.id = r.id_quiz
        WHERE q.id_eleve = ?
        ORDER BY r.cree_le DESC LIMIT 1
    ');
    $st->execute([$u['id']]);
    $row = $st->fetch();

    if ($row) {
        $est_3e_row = ($row['niveau_scolaire'] ?? '') === '3e';
        $reponses_row = $est_3e_row ? [
            'conseil_voie'         => $row['rep_q1'],
            'serie_precise'        => $row['rep_q2'],
            'pourquoi_serie'       => $row['rep_q3'],
            'matieres_a_renforcer' => $row['rep_q4'],
            'debouches_voie'       => $row['rep_q5'],
            'message_parents'      => $row['rep_q6'],
            'fdr_court' => $row['fdr_court'],
            'fdr_moyen' => $row['fdr_moyen'],
            'fdr_long'  => $row['fdr_long'],
        ] : [
            'q1' => $row['rep_q1'], 'q2' => $row['rep_q2'],
            'q3' => $row['rep_q3'], 'q4' => $row['rep_q4'],
            'q5' => $row['rep_q5'], 'q6' => $row['rep_q6'],
            'q7' => $row['rep_q7'],
            'fdr_court' => $row['fdr_court'],
            'fdr_moyen' => $row['fdr_moyen'],
            'fdr_long'  => $row['fdr_long'],
        ];
        $reco = [
            'filiere'   => $row['filiere'],
            'score'     => $row['score'],
            'confiance' => $row['confiance'],
            'reponses'  => $reponses_row,
            'voies_3e' => !empty($row['voies_3e_json']) ? json_decode($row['voies_3e_json'], true) : null,
            'message_etablissement' => $row['message_etablissement'] ?? null,
            'alternatives' => !empty($row['alternatives_json']) ? json_decode($row['alternatives_json'], true) : [],
        ];
    }
}

html_start('Mes résultats');
?>
<div class="container-xl px-3">

  <div class="mb-4">
    <h1 class="h3">Tes résultats, <?= e($u['prenom']) ?> ✨</h1>
    <p class="text-muted">Basés sur ton profil et analysés par notre IA.</p>
  </div>

  <?php if (!$reco): ?>
    <div class="card-pa plain text-center py-5">
      <i class="bi bi-clipboard-x fs-1 text-muted mb-3 d-block"></i>
      <h3 class="h5">Aucune recommandation disponible</h3>
      <p class="text-muted">Tu n'as pas encore répondu au quiz de profilage.</p>
      <a href="<?= BASE_URL ?>/eleve/quiz.php" class="btn btn-violet mt-2">
        <i class="bi bi-clipboard-check me-1"></i>Faire le quiz
      </a>
    </div>
  <?php else: ?>

    <?php if (empty($reco['voies_3e'])): ?>
      <!-- CAS NON-3E : affichage classique avec filière unique -->
      <div class="card-pa gold mb-4">
        <div class="row align-items-center g-4">
          <div class="col-md-3 text-center">
            <div class="score-ring" data-pct="<?= (int)$reco['score'] ?>">
              <div class="inner">
                <?= (int)$reco['score'] ?>%
                <small>compatibilité</small>
              </div>
            </div>
          </div>
          <div class="col-md-9">
            <span class="badge-filiere mb-2 d-inline-block">Filière recommandée</span>
            <h2 class="h3 mb-2"><?= e($reco['filiere']) ?></h2>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="text-muted small">Niveau de confiance :</span>
              <?php
              $conf = $reco['confiance'];
              $cls  = ['eleve' => 'badge-eleve', 'moyen' => 'badge-moyen', 'faible' => 'badge-faible'][$conf] ?? 'badge-moyen';
              $lib  = ['eleve' => '🟢 Élevé', 'moyen' => '🟡 Moyen', 'faible' => '🟠 Faible'][$conf] ?? $conf;
              ?>
              <span class="badge-confiance <?= $cls ?>"><?= $lib ?></span>
            </div>
            <?php if (!empty($reco['serie_recommandee'])): ?>
            <div class="mt-2 small text-muted">
              Série conseillée : <strong><?= e($reco['serie_recommandee']) ?></strong>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if (!empty($reco['profession'])): ?>
      <div class="card-pa plain mb-4">
        <div class="row g-3">
          <div class="col-md-8">
            <?php if (!empty($reco['profession']['domaine'])): ?>
              <p class="small text-muted mb-2">Domaine : <strong><?= e($reco['profession']['domaine']) ?></strong></p>
            <?php endif; ?>
            <p class="mb-2 text-muted"><?= e($reco['profession']['description'] ?? '') ?></p>
            <?php if (!empty($reco['profession']['opportunites'])): ?>
            <p class="small text-muted mb-0"><strong>Opportunités :</strong> <?= e(implode(', ', (array)$reco['profession']['opportunites'])) ?></p>
            <?php endif; ?>
          </div>
          <div class="col-md-4">
            <ul class="list-unstyled small text-muted mb-0">
              <li><strong>Diplôme :</strong> <?= e($reco['profession']['diplome'] ?? 'N/A') ?></li>
              <li><strong>Durée :</strong> <?= e($reco['profession']['duree_formation'] ?? 'N/A') ?></li>
              <li><strong>Niveau d'entrée :</strong> <?= e($reco['profession']['niveau_entree'] ?? 'N/A') ?></li>
            </ul>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if (!empty($reco['alternatives'])): ?>
      <section class="mb-4">
        <h2 class="h5 mb-2">
          <i class="bi bi-lightbulb text-or me-2"></i>
          <?= empty(trim($reco['reponses']['q1'] ?? '')) ? "Pas encore sûr(e) ? Voici d'autres pistes réalisables pour toi" : "D'autres pistes qui peuvent aussi te correspondre" ?>
        </h2>
        <p class="text-muted small mb-3">
          Ces filières correspondent aussi à ton profil (matières, logique, ambition) et restent accessibles avec les établissements du Cameroun.
        </p>
        <div class="row g-3">
          <?php foreach ($reco['alternatives'] as $alt): ?>
          <div class="col-md-4">
            <div class="card-pa plain h-100">
              <span class="badge bg-light text-dark mb-2"><?= (int)$alt['score'] ?>% de compatibilité</span>
              <h3 class="h6 mb-1"><?= e($alt['nom']) ?></h3>
              <?php if (!empty($alt['domaine'])): ?>
                <p class="small text-muted mb-2"><?= e($alt['domaine']) ?></p>
              <?php endif; ?>
              <p class="small mb-2"><?= e($alt['description']) ?></p>
              <?php if (!empty($alt['serie_recommandee'])): ?>
                <p class="small text-muted mb-2">Série conseillée : <strong><?= e($alt['serie_recommandee']) ?></strong></p>
              <?php endif; ?>
              <?php if (!empty($alt['etablissements'])): ?>
                <p class="small mb-1"><strong>Établissements :</strong></p>
                <ul class="small mb-0">
                  <?php foreach ($alt['etablissements'] as $e): ?>
                    <li><?= e($e['nom']) ?> (<?= e($e['ville'] ?? 'Cameroun') ?>)</li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <h2 class="h5 mb-3">Réponses à tes 7 questions</h2>
      <div class="row g-3 mb-4">
        <?php
        $questions_def = [
          ['q1','bi-signpost-2',      'Que vais-je faire ?'],
          ['q2','bi-clipboard-check', 'Ai-je le profil ?'],
          ['q3','bi-geo-alt',         'Où commencer ?'],
          ['q4','bi-list-check',      'Comment commencer ?'],
          ['q5','bi-briefcase',       'Quels débouchés ?'],
          ['q6','bi-hourglass-split', 'Quelle durée ?'],
          ['q7','bi-heart',           'Est-ce que ça me plaît ?'],
        ];
        foreach ($questions_def as $i => [$key, $ico, $label]):
          $rep = $reco['reponses'][$key] ?? '';
        ?>
        <div class="col-md-6">
          <div class="card-pa plain h-100">
            <div class="d-flex gap-3 align-items-start">
              <span class="q-num flex-shrink-0"><?= str_pad($i+1, 2, '0', STR_PAD_LEFT) ?></span>
              <div>
                <p class="fw-bold small text-muted mb-1">
                  <i class="bi <?= $ico ?> me-1"></i><?= e($label) ?>
                </p>
                <p class="mb-0 small"><?= e(safe_text($rep)) ?></p>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    <?php else: ?>
      <!-- CAS 3e : affichage des 3 voies -->
      <section class="mb-5">
        <h2 class="h4 mb-2"><i class="bi bi-signpost-2 text-or me-2"></i>Tes 3 voies possibles après la 3e</h2>
        <p class="text-muted small mb-4">
          <?php if (isset($reco['message_etablissement']) && !empty($reco['message_etablissement'])): ?>
            <?= e($reco['message_etablissement']) ?>
          <?php else: ?>
            On a mis en avant celle qui correspond le mieux à ton profil — mais les deux autres restent ouvertes.
          <?php endif; ?>
        </p>

        <div class="row g-4">
          <?php foreach ($reco['voies_3e'] as $voie): ?>
            <div class="col-md-4">
              <div class="card-pa h-100 <?= $voie['recommandee'] ? 'gold' : 'plain' ?>">
                <?php if ($voie['recommandee']): ?>
                  <span class="badge-filiere mb-2 d-inline-block">✨ Recommandée pour toi</span>
                <?php endif; ?>
                <h3 class="h5 mb-2"><?= e($voie['titre']) ?></h3>

                <p class="small mb-2">
                  <strong>Séries possibles :</strong>
                  <?php foreach ($voie['series_possibles'] as $s): ?>
                    <span class="badge bg-light text-dark me-1"><?= e($s) ?></span>
                  <?php endforeach; ?>
                </p>

                <?php if (!empty($voie['filieres_potentielles'])): ?>
                  <p class="small mb-2"><strong>Métiers/filières accessibles :</strong></p>
                  <ul class="small mb-3">
                    <?php foreach ($voie['filieres_potentielles'] as $f): ?>
                      <li><?= e($f) ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>

                <?php if (!empty($voie['parcours'])): ?>
                  <p class="small mb-2"><strong>Parcours étape par étape :</strong></p>
                  <ol class="small mb-3">
                    <?php foreach ($voie['parcours'] as $etape): ?>
                      <li><?= e($etape) ?></li>
                    <?php endforeach; ?>
                  </ol>
                <?php endif; ?>

                <?php if (!empty($voie['etablissements'])): ?>
                  <p class="small mb-2"><strong>Lycées / collèges recommandés :</strong></p>
                  <div class="row g-2">
                    <?php foreach ($voie['etablissements'] as $etab): ?>
                      <div class="col-12">
                        <div class="card-pa plain p-2 small">
                          <strong><?= e($etab['nom']) ?></strong><br>
                          <i class="bi bi-geo-alt text-or me-1"></i><?= e($etab['ville']) ?><br>
                          <i class="bi bi-shield-check text-or me-1"></i>Établissement <?= e($etab['type'] ?? '') ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <?php if ($voie['cle'] === 'technique'): ?>
                    <p class="small text-muted mt-2">
                      <em>Pour la voie technique, ces lycées techniques sont accessibles dès la 2nde.
                      Après le bac, tu pourras poursuivre en BTS ou dans une école spécialisée.</em>
                    </p>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <h2 class="h5 mb-3">Conseils personnalisés pour toi</h2>
      <div class="row g-3 mb-4">
        <?php
        $cles_3e = [
          ['conseil_voie', 'bi-compass', 'Pourquoi cette voie ?'],
          ['serie_precise', 'bi-book', 'Quelle série précise ?'],
          ['pourquoi_serie', 'bi-question-circle', 'Pourquoi cette série ?'],
          ['matieres_a_renforcer', 'bi-graph-up-arrow', 'Matières à renforcer'],
          ['debouches_voie', 'bi-briefcase', 'Débouchés de la voie'],
          ['message_parents', 'bi-chat-heart', 'Message pour les parents'],
        ];
        foreach ($cles_3e as [$key, $ico, $label]):
          $rep = $reco['reponses'][$key] ?? '';
        ?>
        <div class="col-md-6">
          <div class="card-pa plain h-100">
            <div class="d-flex gap-3 align-items-start">
              <span class="q-num flex-shrink-0"><i class="bi <?= $ico ?>"></i></span>
              <div>
                <p class="fw-bold small text-muted mb-1"><?= e($label) ?></p>
                <p class="mb-0 small"><?= e(safe_text($rep)) ?></p>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    <?php endif; ?>

    <!-- PARTIE COMMUNE : roadmap long terme -->
    <?php if (!empty($reco['fdr_long'])): ?>
    <section class="mt-5 mb-5">
      <h2 class="h4 mb-3">
        <i class="bi bi-robot text-or me-2"></i>Vision à long terme
        <?php if (($reco['source_ia'] ?? '') === 'ia'): ?>
          <span class="badge bg-success ms-2" style="font-size:0.6em;">Généré par IA</span>
        <?php else: ?>
          <span class="badge bg-secondary ms-2" style="font-size:0.6em;">Mode de secours</span>
        <?php endif; ?>
      </h2>
      <div class="card-pa plain">
        <div class="text-muted" style="line-height:1.8;">
          <?= nl2br(e(safe_text($reco['fdr_long'] ?? ''))) ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- SECTION POST-BAC : NE S'AFFICHE QUE SI L'ÉLÈVE N'EST PAS EN 3e -->
    <?php
    // PROBLÈME 1 : on masque les établissements post-bac pour les 3e
    if (empty($reco['voies_3e'])) {
        require_once __DIR__ . '/../../src/ia.php';
        $domaine = $reco['domaine'] ?? null;
        $etabs = [];
        if (!empty($reco['etablissements'])) {
            $etabs = $reco['etablissements'];
        } elseif ($domaine) {
            $ref = etablissements_referentiel();
            $etabs = $ref[$domaine] ?? [];
        }
        if (!empty($etabs)):
    ?>
    <section class="mt-5 mb-5">
      <h2 class="h4 mb-3"><i class="bi bi-building text-or me-2"></i>Écoles et universités au Cameroun</h2>
      <p class="text-muted small mb-3">Voici les établissements qui proposent cette formation au Cameroun :</p>
      <div class="row g-3">
        <?php foreach ($etabs as $e): ?>
        <div class="col-md-6">
          <div class="card-pa">
            <h5 class="mb-2"><?= e($e['nom']) ?></h5>
            <div class="small">
              <p class="mb-1">
                <i class="bi bi-geo-alt text-or me-1"></i>
                <strong><?= e($e['ville']) ?></strong>
              </p>
              <p class="mb-1">
                <i class="bi bi-shield-check text-or me-1"></i>
                Établissement <strong><?= e($e['type']) ?></strong>
              </p>
              <?php if (!empty($e['filieres'])): ?>
              <p class="mb-0 text-muted">
                <strong>Filières :</strong><br>
                <?= e(implode(', ', $e['filieres'])) ?>
              </p>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php
        endif;
    } // fin if empty(voies_3e)
    ?>

    <div class="text-center mt-5">
      <a href="<?= BASE_URL ?>/eleve/feuille_route.php" class="btn btn-violet btn-lg px-4 me-2">
        <i class="bi bi-signpost-2 me-1"></i>Voir ma feuille de route
      </a>
      <a href="<?= BASE_URL ?>/eleve/quiz.php" class="btn btn-outline-violet">
        <i class="bi bi-arrow-repeat me-1"></i>Refaire le quiz
      </a>
    </div>

  <?php endif; ?>
</div>
<?php html_end(); ?>