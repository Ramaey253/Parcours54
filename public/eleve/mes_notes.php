<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';
require_once __DIR__ . '/../../src/ia.php';

require_login();
require_role(['eleve']);
$u = user();

$st = db()->prepare('SELECT id_utilisateur FROM eleves WHERE id_utilisateur = ?');
$st->execute([$u['id']]);
$eleve = $st->fetch();
$idEleve = $eleve ? (int)$eleve['id_utilisateur'] : 0;

$notesParMatiere = $idEleve ? recuperer_notes_eleve($idEleve) : [];

$matieresSuggerees = ['Français', 'Mathématiques', 'Anglais', 'Physique-Chimie', 'SVT', 'Histoire-Géographie', 'Philosophie', 'Espagnol/Allemand', 'EPS'];

html_start('Mes notes');
?>
<div class="container-xl px-3" style="max-width:900px;">

  <div class="mb-4">
    <h1 class="h3">Mes notes par séquence, <?= e($u['prenom']) ?> 📊</h1>
    <p class="text-muted">Ajoute tes notes ici pour que le coach IA puisse te donner des conseils vraiment adaptés à toi.</p>
  </div>

  <div class="card-pa plain mb-4">
    <h2 class="h6 mb-3">Ajouter une note</h2>
    <form method="POST" action="<?= BASE_URL ?>/src/Action/enregistrer_notes.php" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Matière</label>
        <input type="text" class="form-control" name="matiere" list="liste-matieres" required placeholder="ex: Mathématiques">
        <datalist id="liste-matieres">
          <?php foreach ($matieresSuggerees as $m): ?>
            <option value="<?= e($m) ?>">
          <?php endforeach; ?>
        </datalist>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Séquence</label>
        <select class="form-select" name="sequence" required>
          <option value="Séquence 1">Séquence 1</option>
          <option value="Séquence 2">Séquence 2</option>
          <option value="Séquence 3">Séquence 3</option>
          <option value="Séquence 4">Séquence 4</option>
          <option value="Séquence 5">Séquence 5</option>
          <option value="Séquence 6">Séquence 6</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Note</label>
        <input type="number" step="0.01" min="0" max="20" class="form-control" name="note" required placeholder="14.5">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Sur</label>
        <input type="number" step="0.01" min="1" class="form-control" name="note_max" value="20" required>
      </div>
      <div class="col-md-1">
        <button type="submit" class="btn btn-violet w-100"><i class="bi bi-plus-lg"></i></button>
      </div>
    </form>
  </div>

  <?php if (empty($notesParMatiere)): ?>
    <div class="card-pa plain text-center py-5">
      <i class="bi bi-clipboard-data fs-1 text-muted mb-3 d-block"></i>
      <p class="text-muted mb-0">Aucune note enregistrée pour l'instant. Ajoute ta première note ci-dessus.</p>
    </div>
  <?php else: ?>
    <?php foreach ($notesParMatiere as $matiere => $notes): ?>
      <div class="card-pa plain mb-3">
        <h3 class="h6 mb-3"><?= e($matiere) ?></h3>
        <table class="table table-pa mb-0 small">
          <thead><tr><th>Séquence</th><th>Note</th></tr></thead>
          <tbody>
            <?php foreach ($notes as $n): ?>
              <tr>
                <td><?= e($n['sequence']) ?></td>
                <td><?= e(rtrim(rtrim(number_format((float)$n['note'],2,'.',''),'0'),'.')) ?> / <?= e(rtrim(rtrim(number_format((float)$n['note_max'],2,'.',''),'0'),'.')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="text-center mt-4 mb-5">
    <a href="<?= BASE_URL ?>/eleve/chatbot.php" class="btn btn-violet btn-lg px-4">
      <i class="bi bi-chat-dots me-1"></i>Parler au coach IA
    </a>
  </div>

</div>
<?php html_end(); ?>
