<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';
require_once __DIR__ . '/../../src/ia.php';

require_login();
require_role(['parent']);
$u = user();

// Récupérer le ou les enfants liés
$st = db()->prepare('
    SELECT u.id, u.prenom, u.nom, e.ville, e.id_classe
    FROM parents_eleves pe
    JOIN utilisateurs u ON u.id = pe.id_eleve
    LEFT JOIN eleves e ON e.id_utilisateur = u.id
    WHERE pe.id_parent = ?
');
$st->execute([$u['id']]);
$enfants = $st->fetchAll();

// Enfant sélectionné (par défaut : le premier)
$id_enfant = isset($_GET['enfant']) ? (int)$_GET['enfant'] : ($enfants[0]['id'] ?? 0);

// Vérification de sécurité : ce parent peut-il voir cet enfant ?
$reco = null;
$enfant_info = null;
$avis_parent = null;
$conseillers = [];
if ($id_enfant && parent_peut_voir($id_enfant)) {
    foreach ($enfants as $enf) {
        if ($enf['id'] === $id_enfant) { $enfant_info = $enf; break; }
    }
    // Dernière recommandation de l'enfant
    $st2 = db()->prepare('
        SELECT r.*, r.filiere, r.score, r.confiance, q.niveau_scolaire
        FROM recommandations r
        JOIN quiz q ON q.id = r.id_quiz
        WHERE q.id_eleve = ?
        ORDER BY r.cree_le DESC LIMIT 1
    ');
    $st2->execute([$id_enfant]);
    $row = $st2->fetch();
    if ($row) {
        $reco = $row;
    }

    // Avis du parent déjà enregistré, le cas échéant
    $st3 = db()->prepare('SELECT avis_texte FROM avis_parents WHERE id_parent = ? AND id_eleve = ?');
    $st3->execute([$u['id'], $id_enfant]);
    $avis_parent = $st3->fetchColumn() ?: null;

    // Conseiller(s) d'orientation assigné(s) à la classe de l'enfant
    if (!empty($enfant_info['id_classe'])) {
        $st4 = db()->prepare('
            SELECT ut.prenom, ut.nom, ut.email
            FROM conseillers_classes cc
            JOIN utilisateurs ut ON ut.id = cc.id_conseiller
            WHERE cc.id_classe = ?
        ');
        $st4->execute([$enfant_info['id_classe']]);
        $conseillers = $st4->fetchAll();
    }
}


html_start('Suivi de mon enfant');
?>
<div class="container-xl px-3">
  <div class="mb-4">
    <h1 class="h3">Espace parent</h1>
    <p class="text-muted">Suivez l'orientation de votre enfant, avec un résumé pensé pour vous.</p>
  </div>

  <?php if (empty($enfants)): ?>
    <div class="card-pa plain text-center py-5">
      <i class="bi bi-person-x fs-1 text-muted mb-3 d-block"></i>
      <h3 class="h5">Aucun enfant lié à votre compte</h3>
      <p class="text-muted">Contactez l'établissement de votre enfant pour obtenir le lien.</p>
    </div>

  <?php else: ?>

    <!-- Sélecteur si plusieurs enfants -->
    <?php if (count($enfants) > 1): ?>
    <ul class="nav nav-pills mb-4">
      <?php foreach ($enfants as $enf): ?>
      <li class="nav-item">
        <a class="nav-link <?= $enf['id'] === $id_enfant ? 'active' : '' ?>"
           href="?enfant=<?= $enf['id'] ?>">
          <?= e($enf['prenom'] . ' ' . $enf['nom']) ?>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <?php if (!$enfant_info || !$reco): ?>
      <div class="card-pa plain text-center py-5">
        <i class="bi bi-hourglass-split fs-1 text-muted mb-3 d-block"></i>
        <h3 class="h5">Votre enfant n'a pas encore complété le quiz</h3>
        <p class="text-muted">Une recommandation apparaîtra ici dès qu'il l'aura terminé.</p>
      </div>

    <?php else: ?>
      <!-- Résumé orienté parent : coût, durée, débouchés -->
      <div class="card-pa gold mb-4">
        <div class="row g-3 align-items-center">
          <div class="col-md-2 text-center">
            <div class="score-ring" data-pct="<?= (int)$reco['score'] ?>">
              <div class="inner">
                <?= (int)$reco['score'] ?>%
                <small>compatibilité</small>
              </div>
            </div>
          </div>
          <div class="col-md-10">
            <p class="text-muted small fw-bold mb-1">
              <i class="bi bi-mortarboard me-1"></i>Filière recommandée pour <?= e($enfant_info['prenom']) ?>
            </p>
            <h2 class="h4 mb-2"><?= e($reco['filiere']) ?></h2>
          </div>
        </div>
      </div>

      <?php
      $mp = !empty($row['message_parent_json']) ? json_decode($row['message_parent_json'], true) : null;
      ?>

      <!-- Infos clés pour le parent : coût, durée, débouchés -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="card-pa plain h-100">
            <p class="text-muted small fw-bold mb-2">
              <i class="bi bi-cash-coin text-or me-1"></i>Coût / accessibilité
            </p>
            <p class="mb-0"><?= e($mp['cout'] ?? "Consultez les résultats détaillés pour en savoir plus sur le coût de cette formation.") ?></p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card-pa plain h-100">
            <p class="text-muted small fw-bold mb-2">
              <i class="bi bi-hourglass-split text-or me-1"></i>Durée des études
            </p>
            <p class="mb-0"><?= e($mp['duree'] ?? ($reco['rep_q6'] ?: 'Information disponible dans les résultats de votre enfant.')) ?></p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card-pa plain h-100">
            <p class="text-muted small fw-bold mb-2">
              <i class="bi bi-briefcase text-or me-1"></i>Débouchés
            </p>
            <p class="mb-0"><?= e($mp['debouches'] ?? ($reco['rep_q5'] ?: 'Consultez les résultats de votre enfant pour le détail.')) ?></p>
          </div>
        </div>
      </div>

      <?php $est_3e = ($reco['niveau_scolaire'] ?? '') === '3e'; ?>

      <?php if ($est_3e): ?>
      <div class="card-pa plain mb-3" style="border-left:4px solid var(--accent);">
        <p class="mb-0 small">
          <i class="bi bi-info-circle text-or me-1"></i>
          <strong><?= e($enfant_info['prenom']) ?> est encore en 3e</strong> — la feuille de route ci-dessous est une
          <strong>projection indicative</strong>, basée sur la voie recommandée aujourd'hui. Elle pourra évoluer une fois
          la série définitive choisie. C'est pourquoi cette vision long terme vous est réservée à vous plutôt qu'à
          <?= e($enfant_info['prenom']) ?> à ce stade — pour qu'il/elle se concentre d'abord sur le choix de sa voie,
          sans pression inutile.
        </p>
      </div>
      <?php endif; ?>

      <!-- Feuille de route : court / moyen / long terme -->
      <h2 class="h5 mb-3"><?= $est_3e ? 'Feuille de route probable' : 'Prochaines étapes concrètes' ?></h2>
      <?php
      $horizons_parent = [
        ['libelle' => '⏱ Court terme',            'cle' => 'fdr_court', 'couleur' => '#D9A441'],
        ['libelle' => '📅 Moyen terme',            'cle' => 'fdr_moyen', 'couleur' => '#5B2C8F'],
        ['libelle' => '🎯 Long terme',             'cle' => 'fdr_long',  'couleur' => '#1F9D55'],
      ];
      foreach ($horizons_parent as $h):
        $etapes_h = array_filter(array_map('trim', explode("\n", $reco[$h['cle']] ?? '')));
        if (empty($etapes_h)) continue;
      ?>
      <div class="mb-4">
        <span class="horizon-badge mb-2 d-inline-block"
              style="background:<?= $h['couleur'] ?>22;color:<?= $h['couleur'] ?>">
          <?= e($h['libelle']) ?>
        </span>
        <div class="roadmap">
          <?php foreach ($etapes_h as $etape): ?>
          <div class="roadmap-step">
            <p class="mb-0"><?= e($etape) ?></p>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <!-- Et si mon avis est différent de la recommandation ? -->
      <?php if (!empty($mp['si_avis_different'])): ?>
      <div class="card-pa plain mb-4">
        <p class="text-muted small fw-bold mb-2">
          <i class="bi bi-chat-heart text-or me-1"></i>Et si vous pensiez plutôt à une autre voie pour votre enfant ?
        </p>
        <p class="mb-0"><?= e($mp['si_avis_different']) ?></p>
      </div>
      <?php endif; ?>

      <!-- Mini-guide : accompagner sans imposer -->
      <?php if (!empty($mp['guide_accompagnement'])): ?>
      <div class="card-pa plain mb-5">
        <p class="text-muted small fw-bold mb-3">
          <i class="bi bi-lightbulb text-or me-1"></i>Comment accompagner votre enfant sans lui imposer un choix
        </p>
        <ul class="mb-0 ps-3">
          <?php foreach ($mp['guide_accompagnement'] as $conseil): ?>
          <li class="mb-2"><?= e($conseil) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <!-- Avis du parent : saisie + comparaison concrète -->
      <div class="card-pa plain mb-4">
        <p class="text-muted small fw-bold mb-3">
          <i class="bi bi-pencil-square text-or me-1"></i>Aviez-vous une autre orientation en tête ?
        </p>

        <?php if ($avis_parent === null): ?>
          <p class="small text-muted mb-3">
            Dites-nous ce à quoi vous pensiez pour <?= e($enfant_info['prenom']) ?> — nous comparerons avec la recommandation pour en discuter concrètement.
          </p>
          <form action="<?= BASE_URL ?>/src/Action/enregistrer_avis_parent.php" method="post" class="d-flex gap-2 flex-wrap">
            <input type="hidden" name="id_eleve" value="<?= (int)$id_enfant ?>">
            <input type="text" name="avis_texte" class="form-control" style="max-width:420px"
                   placeholder="Ex : je pensais plutôt à médecine..." maxlength="255" required>
            <button type="submit" class="btn btn-violet">Enregistrer mon avis</button>
          </form>
        <?php else: ?>
          <p class="small mb-3">
            <span class="text-muted">Votre avis enregistré :</span> « <?= e($avis_parent) ?> »
          </p>
          <?php
          $comparaison = comparer_avis_parent($avis_parent, $reco['filiere']);
          ?>
          <div class="mb-3">
            <p class="mb-0"><?= e($comparaison['texte']) ?></p>
          </div>
          <form action="<?= BASE_URL ?>/src/Action/enregistrer_avis_parent.php" method="post" class="d-flex gap-2 flex-wrap">
            <input type="hidden" name="id_eleve" value="<?= (int)$id_enfant ?>">
            <input type="text" name="avis_texte" class="form-control" style="max-width:420px"
                   placeholder="Modifier mon avis..." maxlength="255" value="<?= e($avis_parent) ?>" required>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Modifier</button>
          </form>
        <?php endif; ?>
      </div>

      <!-- Contacter le conseiller d'orientation -->
      <div class="card-pa plain mb-5">
        <p class="text-muted small fw-bold mb-3">
          <i class="bi bi-headset text-or me-1"></i>En discuter avec le conseiller d'orientation
        </p>
        <?php if (empty($conseillers)): ?>
          <p class="small text-muted mb-0">
            Aucun conseiller n'est encore associé à la classe de <?= e($enfant_info['prenom']) ?>. Rapprochez-vous de l'établissement pour obtenir un contact.
          </p>
        <?php else: ?>
          <?php foreach ($conseillers as $c):
            $sujet = rawurlencode("Orientation de {$enfant_info['prenom']} {$enfant_info['nom']}");
            $corps = rawurlencode(
                "Bonjour {$c['prenom']},\n\n"
                . "Je souhaiterais échanger au sujet de l'orientation de {$enfant_info['prenom']} "
                . "(filière recommandée par ParcoursAvenir : {$reco['filiere']})."
                . ($avis_parent ? " De mon côté, je pensais plutôt à : $avis_parent." : "")
                . "\n\nMerci de me recontacter pour convenir d'un rendez-vous.\n\nCordialement."
            );
          ?>
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div>
              <strong><?= e($c['prenom'] . ' ' . $c['nom']) ?></strong>
              <span class="text-muted small d-block"><?= e($c['email']) ?></span>
            </div>
            <a class="btn btn-violet btn-sm"
               href="mailto:<?= e($c['email']) ?>?subject=<?= $sujet ?>&body=<?= $corps ?>">
              <i class="bi bi-envelope me-1"></i>Contacter par e-mail
            </a>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php html_end(); ?>


