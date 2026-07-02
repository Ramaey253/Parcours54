<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';
require_once __DIR__ . '/../../src/ia.php';

require_login();
require_role(['eleve']);
$u = user();

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['niveau_scolaire']) || empty($_POST['competence_logique'])) {
        $erreur = 'Merci de répondre au moins aux questions obligatoires (niveau et logique).';
    } else {
        $reponses = [
            'niveau_scolaire'    => $_POST['niveau_scolaire'] ?? '',
            'matieres_preferees' => $_POST['matieres_preferees'] ?? [],
            'competence_logique' => $_POST['competence_logique'] ?? 'moyen',
            'ambitions'          => trim($_POST['ambitions'] ?? ''),
            'budget_familial'    => $_POST['budget_familial'] ?? 'non_renseigne',
            'opportunite_etranger' => isset($_POST['opportunite_etranger']) ? 1 : 0,
            'consentement'       => isset($_POST['consentement']) ? 1 : 0,
            'ville'              => trim($_POST['ville'] ?? ''),
            'moyenne_matiere_cle' => !empty($_POST['moyenne_matiere_cle']) ? (float) $_POST['moyenne_matiere_cle'] : null,
            // NOUVEAU : 3 moyennes précises (élèves de 3e uniquement) pour
            // pouvoir dire précisément "renforce telle matière" plutôt
            // qu'un conseil vague.
            'moyenne_francais'       => !empty($_POST['moyenne_francais']) ? (float) $_POST['moyenne_francais'] : null,
            'moyenne_mathematiques'  => !empty($_POST['moyenne_mathematiques']) ? (float) $_POST['moyenne_mathematiques'] : null,
            'moyenne_sciences'       => !empty($_POST['moyenne_sciences']) ? (float) $_POST['moyenne_sciences'] : null,
            // NOUVEAU : Langue choisie
            'langue_choisie'     => trim($_POST['langue_choisie'] ?? 'Anglais'),
        ];

        $matieres_str = implode(',', array_map('htmlspecialchars', (array)$reponses['matieres_preferees']));
        $st = db()->prepare('INSERT INTO quiz
            (id_eleve, niveau_scolaire, matieres_preferees, competence_logique,
             ambitions, budget_familial, opportunite_etranger, consentement, moyenne_matiere_cle,
             moyenne_francais, moyenne_mathematiques, moyenne_sciences, ville, langue_choisie)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $u['id'],
            $reponses['niveau_scolaire'],
            $matieres_str,
            $reponses['competence_logique'],
            $reponses['ambitions'],
            $reponses['budget_familial'],
            $reponses['opportunite_etranger'],
            $reponses['consentement'],
            $reponses['moyenne_matiere_cle'],
            $reponses['moyenne_francais'],
            $reponses['moyenne_mathematiques'],
            $reponses['moyenne_sciences'],
            $reponses['ville'],
            $reponses['langue_choisie'], // Nouvelle colonne
        ]);
        $id_quiz = db()->lastInsertId();

        $reponses['matieres_preferees'] = (array)$reponses['matieres_preferees'];
        $reco = generer_recommandation($reponses);

        $fdr = $reco['reponses'];
        $est_3e_save = ($reponses['niveau_scolaire'] === '3e');
        // Pour un 3e, $fdr n'a pas de clés q1..q7 (il a conseil_voie, serie_precise,
        // pourquoi_serie, matieres_a_renforcer, debouches_voie, message_parents).
        // On les range dans rep_q1..rep_q6 pour qu'elles soient bien enregistrées
        // en base (au lieu de rester vides), et rep_q7 reste inutilisé pour un 3e.
        if ($est_3e_save) {
            $rep1 = $fdr['conseil_voie'] ?? '';
            $rep2 = $fdr['serie_precise'] ?? '';
            $rep3 = $fdr['pourquoi_serie'] ?? '';
            $rep4 = $fdr['matieres_a_renforcer'] ?? '';
            $rep5 = $fdr['debouches_voie'] ?? '';
            $rep6 = $fdr['message_parents'] ?? '';
            $rep7 = '';
        } else {
            $rep1 = $fdr['q1'] ?? '';
            $rep2 = $fdr['q2'] ?? '';
            $rep3 = $fdr['q3'] ?? '';
            $rep4 = $fdr['q4'] ?? '';
            $rep5 = $fdr['q5'] ?? '';
            $rep6 = $fdr['q6'] ?? '';
            $rep7 = $fdr['q7'] ?? '';
        }
        $voies_json = $reco['voies_3e'] !== null ? json_encode($reco['voies_3e'], JSON_UNESCAPED_UNICODE) : null;
        $alternatives_json = !empty($reco['alternatives']) ? json_encode($reco['alternatives'], JSON_UNESCAPED_UNICODE) : null;
        $message_etablissement = $reco['message_etablissement'] ?? null;
        $message_parent_json = !empty($reco['message_parent']) ? json_encode($reco['message_parent'], JSON_UNESCAPED_UNICODE) : null;
        $st2 = db()->prepare('INSERT INTO recommandations
            (id_quiz, filiere, score, confiance,
             rep_q1, rep_q2, rep_q3, rep_q4, rep_q5, rep_q6, rep_q7,
             fdr_court, fdr_moyen, fdr_long, voies_3e_json, message_etablissement, alternatives_json, message_parent_json)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st2->execute([
            $id_quiz,
            $reco['filiere'],
            $reco['score'],
            $reco['confiance'],
            $rep1,
            $rep2,
            $rep3,
            $rep4,
            $rep5,
            $rep6,
            $rep7,
            $fdr['fdr_court'] ?? '',
            $fdr['fdr_moyen'] ?? '',
            $fdr['fdr_long']  ?? '',
            $voies_json,
            $message_etablissement,
            $alternatives_json,
            $message_parent_json,
        ]);

        $_SESSION['derniere_reco'] = $reco;
        header('Location: ' . BASE_URL . '/eleve/resultats.php');
        exit;
    }
}

html_start('Mon quiz d\'orientation');
?>
<div class="container-xl px-3" style="max-width:760px">

  <div class="mb-4">
    <h1 class="h3">Bonjour <?= e($u['prenom']) ?> 👋</h1>
    <p class="text-muted">Réponds à ces questions pour découvrir la filière qui te correspond.</p>
  </div>

  <?php if ($erreur): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($erreur) ?></div>
  <?php endif; ?>

  <div class="quiz-progress mb-4">
    <div class="d-flex justify-content-between small text-muted mb-1">
      <span>Progression</span><span class="progress-label">0%</span>
    </div>
    <div class="progress" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
      <div class="progress-bar" style="width:0%"></div>
    </div>
  </div>

  <form method="post" action="<?= BASE_URL ?>/eleve/quiz.php" class="quiz-form">

    <!-- Q1 : Niveau scolaire -->
    <fieldset class="quiz-fieldset">
      <legend><i class="bi bi-mortarboard text-or me-2"></i>Quel est ton niveau actuel ? <span class="text-danger">*</span></legend>
      <?php foreach ([
        '3e'        => 'Classe de 3e',
        'lycee'     => 'Lycée (2nde, 1ère, Terminale)',
        'bachelier' => 'Nouveau bachelier',
      ] as $val => $lib): ?>
      <label class="choice-card">
        <input class="form-check-input me-2" type="radio" name="niveau_scolaire"
               value="<?= e($val) ?>" <?= (($_POST['niveau_scolaire'] ?? '') === $val) ? 'checked' : '' ?> required>
        <?= e($lib) ?>
      </label>
      <?php endforeach; ?>
    </fieldset>

    <!-- Q2 : Matières -->
    <fieldset class="quiz-fieldset">
      <legend><i class="bi bi-book text-or me-2"></i>Quelles matières préfères-tu ? <span class="text-muted small fw-normal">(plusieurs réponses possibles)</span></legend>
      <?php
      $matieres_post = (array)($_POST['matieres_preferees'] ?? []);
      foreach ([
        'mathematiques' => 'Mathématiques',
        'sciences'      => 'Sciences (Physique, Chimie, SVT)',
        'langues'       => 'Langues (Français, Anglais…)',
        'litterature'   => 'Littérature / Philosophie / Histoire',
        'technique'     => 'Matières techniques / pratiques',
      ] as $val => $lib): ?>
      <label class="choice-card">
        <input class="form-check-input me-2" type="checkbox" name="matieres_preferees[]"
               value="<?= e($val) ?>" <?= in_array($val, $matieres_post) ? 'checked' : '' ?>>
        <?= e($lib) ?>
      </label>
      <?php endforeach; ?>
    </fieldset>

    <!-- Q3 : Logique -->
    <fieldset class="quiz-fieldset">
      <legend><i class="bi bi-lightbulb text-or me-2"></i>Comment évalues-tu ta logique et ta capacité à résoudre des problèmes ? <span class="text-danger">*</span></legend>
      <p class="text-muted small mb-2" style="margin-top:-4px;">
        Pas d'inquiétude si ce n'est pas ton point fort : ça ne change pas la filière qu'on te propose,
        ça nous aide juste à te dire sur quoi t'entraîner pour progresser vers ton objectif.
      </p>
      <?php foreach ([
        'faible' => 'Plutôt difficile pour moi',
        'moyen'  => 'Ça dépend des situations',
        'fort'   => 'C\'est un de mes points forts',
      ] as $val => $lib): ?>
      <label class="choice-card">
        <input class="form-check-input me-2" type="radio" name="competence_logique"
               value="<?= e($val) ?>" <?= (($_POST['competence_logique'] ?? '') === $val) ? 'checked' : '' ?> required>
        <?= e($lib) ?>
      </label>
      <?php endforeach; ?>
    </fieldset>

    <!-- Q3bis : Moyennes -->
    <fieldset class="quiz-fieldset">
      <!-- Bloc affiché pour les élèves de 3e : 3 moyennes précises -->
      <div id="bloc-moyennes-3e">
        <legend><i class="bi bi-graph-up text-or me-2"></i>Si tu as une idée, quelles sont tes moyennes approximatives dans ces 3 matières ? <span class="badge bg-secondary fw-normal ms-1">Optionnel</span></legend>
        <p class="text-muted small mb-3" style="margin-top:-4px;">
          Ça nous permet de te dire précisément sur quelle matière mettre l'accent pour te
          préparer à ton rêve — jamais de te décourager, juste de te conseiller.
        </p>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Français</label>
            <input type="number" step="0.01" min="0" max="20" class="form-control" name="moyenne_francais"
                   value="<?= e($_POST['moyenne_francais'] ?? '') ?>" placeholder="Ex : 13.5">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Mathématiques</label>
            <input type="number" step="0.01" min="0" max="20" class="form-control" name="moyenne_mathematiques"
                   value="<?= e($_POST['moyenne_mathematiques'] ?? '') ?>" placeholder="Ex : 11">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Sciences (Physique/SVT)</label>
            <input type="number" step="0.01" min="0" max="20" class="form-control" name="moyenne_sciences"
                   value="<?= e($_POST['moyenne_sciences'] ?? '') ?>" placeholder="Ex : 14">
          </div>
        </div>
      </div>

      <!-- Bloc affiché pour lycée/bachelier : ancien champ unique, inchangé -->
      <div id="bloc-moyenne-lycee" style="display:none;">
        <legend><i class="bi bi-graph-up text-or me-2"></i>Si tu as une idée, quelle est ta moyenne approximative dans la matière la plus liée à ton rêve ? <span class="badge bg-secondary fw-normal ms-1">Optionnel</span></legend>
        <p class="text-muted small mb-2" style="margin-top:-4px;">
          Par exemple en SVT si tu rêves de médecine, ou en maths si tu rêves d'ingénierie.
          Ça nous permet de te dire précisément sur quoi te concentrer — jamais de te décourager.
        </p>
        <input type="number" step="0.01" min="0" max="20" class="form-control" name="moyenne_matiere_cle"
               value="<?= e($_POST['moyenne_matiere_cle'] ?? '') ?>" placeholder="Ex : 13.5 (sur 20)">
      </div>
    </fieldset>

    <!-- Q4 : Ville -->
    <fieldset class="quiz-fieldset">
      <legend><i class="bi bi-geo-alt text-or me-2"></i>Dans quelle ville / région es-tu ?</legend>
      <input type="text" class="form-control" name="ville"
             value="<?= e($_POST['ville'] ?? '') ?>"
             placeholder="Ex : Yaoundé, Douala, Bafoussam…">
    </fieldset>

    <!-- Q5 : Ambitions -->
    <fieldset class="quiz-fieldset">
      <legend><i class="bi bi-flag text-or me-2"></i><span id="legende-ambition">Quelle est ton ambition principale ?</span></legend>
      <p class="text-muted small mb-2" style="margin-top:-4px;" id="aide-ambition">
        Ex : devenir ingénieur, créer ma propre entreprise, travailler à l'international…
      </p>
      <textarea class="form-control" name="ambitions" rows="3"
                id="champ-ambition"
                placeholder="Ex : devenir ingénieur, créer ma propre entreprise, travailler à l'international…"><?= e($_POST['ambitions'] ?? '') ?></textarea>
    </fieldset>

    <!-- Q6 : Langue vivante (visible uniquement pour 3e) -->
    <fieldset class="quiz-fieldset" id="langue-fieldset" style="display:none;">
      <legend><i class="bi bi-translate text-or me-2"></i>Quelle langue vivante étudies-tu principalement ?</legend>
      <select class="form-select" name="langue_choisie">
        <option value="Anglais" <?= (($_POST['langue_choisie'] ?? 'Anglais') === 'Anglais') ? 'selected' : '' ?>>Anglais</option>
        <option value="Français" <?= (($_POST['langue_choisie'] ?? '') === 'Français') ? 'selected' : '' ?>>Français</option>
        <option value="Chinois" <?= (($_POST['langue_choisie'] ?? '') === 'Chinois') ? 'selected' : '' ?>>Chinois</option>
        <option value="Allemand" <?= (($_POST['langue_choisie'] ?? '') === 'Allemand') ? 'selected' : '' ?>>Allemand</option>
        <option value="Espagnol" <?= (($_POST['langue_choisie'] ?? '') === 'Espagnol') ? 'selected' : '' ?>>Espagnol</option>
        <option value="Autre" <?= (($_POST['langue_choisie'] ?? '') === 'Autre') ? 'selected' : '' ?>>Autre</option>
      </select>
      <p class="text-muted small mt-2">Cette information nous aide à adapter le conseil pour la voie littéraire.</p>
    </fieldset>

    <!-- Q7 : Situation familiale -->
    <fieldset class="quiz-fieldset">
      <legend>
        <i class="bi bi-house-heart text-or me-2"></i>Situation familiale
        <span class="badge bg-secondary fw-normal ms-1">Optionnel</span>
      </legend>
      <p class="text-muted small mb-3">
        Ces informations aident l'IA à te proposer des filières réellement accessibles.
        Elles restent strictement confidentielles.
      </p>

      <label class="form-label fw-semibold small">Penses-tu que tes parents pourraient financer facilement des études longues ?</label>
      <p class="text-muted small mb-2" style="margin-top:-4px;">
        Pas besoin de connaître un montant précis — réponds selon ce que tu en sais ou en as entendu à la maison.
      </p>
      <?php foreach ([
        'non_renseigne' => 'Je ne sais pas / je préfère ne pas répondre',
        'faible'        => 'Plutôt difficile, mes parents en parlent comme une contrainte',
        'moyen'         => 'Ça devrait aller, sans être simple',
        'eleve'         => 'Oui, ce n\'est pas un souci pour ma famille',
      ] as $val => $lib): ?>
      <label class="choice-card">
        <input class="form-check-input me-2" type="radio" name="budget_familial"
               value="<?= e($val) ?>" <?= (($_POST['budget_familial'] ?? 'non_renseigne') === $val) ? 'checked' : '' ?>>
        <?= e($lib) ?>
      </label>
      <?php endforeach; ?>

      <div class="form-check mt-3">
        <input class="form-check-input" type="checkbox" name="opportunite_etranger"
               id="op_etranger" value="1" <?= isset($_POST['opportunite_etranger']) ? 'checked' : '' ?>>
        <label class="form-check-label small" for="op_etranger">
          J'ai des opportunités ou des proches à l'étranger
        </label>
      </div>
      <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" name="consentement"
               id="consentement" value="1" <?= isset($_POST['consentement']) ? 'checked' : '' ?>>
        <label class="form-check-label small" for="consentement">
          J'accepte que ces informations soient utilisées pour personnaliser mes recommandations
        </label>
      </div>
    </fieldset>

    <button type="submit" class="btn btn-violet btn-lg w-100 mb-5">
      <i class="bi bi-send-check me-1"></i>Envoyer mes réponses et obtenir ma recommandation
    </button>

  </form>
</div>

<script>
(function () {
  var radiosNiveau = document.querySelectorAll('input[name="niveau_scolaire"]');
  var legendeAmbition = document.getElementById('legende-ambition');
  var aideAmbition = document.getElementById('aide-ambition');
  var champAmbition = document.getElementById('champ-ambition');
  var langueFieldset = document.getElementById('langue-fieldset');
  var blocMoyennes3e = document.getElementById('bloc-moyennes-3e');
  var blocMoyenneLycee = document.getElementById('bloc-moyenne-lycee');

  var textesParNiveau = {
    '3e': {
      legende: "Quel métier te fait rêver, plus tard ?",
      aide: "Pas besoin d'être sûr à 100% — ça nous aide à te proposer la série la plus adaptée pour garder ce métier accessible (Ex : devenir médecin, ingénieur, enseignant…).",
      placeholder: "Ex : je voudrais devenir médecin, ingénieur, enseignant…",
    },
    'lycee': {
      legende: "Quelle est ton ambition principale après le bac ?",
      aide: "Ex : devenir ingénieur, créer ma propre entreprise, travailler à l'international…",
      placeholder: "Ex : devenir ingénieur, créer ma propre entreprise, travailler à l'international…",
    },
    'bachelier': {
      legende: "Vers quel métier ou quelle filière veux-tu te diriger maintenant ?",
      aide: "Sois aussi précis que possible, ça nous permet de cibler la meilleure filière post-bac pour toi.",
      placeholder: "Ex : médecine, ingénierie informatique, droit, gestion…",
    },
  };

  function appliquerTextes(niveau) {
    var t = textesParNiveau[niveau] || textesParNiveau['lycee'];
    legendeAmbition.textContent = t.legende;
    aideAmbition.textContent = t.aide;
    champAmbition.setAttribute('placeholder', t.placeholder);

    // Afficher/cacher le champ langue
    if (niveau === '3e') {
      langueFieldset.style.display = 'block';
    } else {
      langueFieldset.style.display = 'none';
    }

    // Afficher les 3 moyennes précises pour les 3e, l'ancien champ
    // unique pour lycée/bachelier (parcours inchangé pour eux).
    if (niveau === '3e') {
      blocMoyennes3e.style.display = 'block';
      blocMoyenneLycee.style.display = 'none';
    } else {
      blocMoyennes3e.style.display = 'none';
      blocMoyenneLycee.style.display = 'block';
    }
  }

  radiosNiveau.forEach(function (radio) {
    radio.addEventListener('change', function () {
      appliquerTextes(radio.value);
    });
    if (radio.checked) {
      appliquerTextes(radio.value);
    }
  });
})();
</script>

<?php html_end(); ?>