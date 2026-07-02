<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';

require_login();
require_role(['admin']);
$u    = user();
$etab = $u['id_etablissement'];

$msg = $err = '';

// Ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {
    $nom    = trim($_POST['nom']    ?? '');
    $niveau = $_POST['niveau'] ?? '';
    $annee  = trim($_POST['annee_scolaire'] ?? '2025-2026');
    if (!$nom || !$niveau) {
        $err = 'Le nom et le niveau sont obligatoires.';
    } else {
        try {
            $st = db()->prepare('INSERT INTO classes (id_etablissement,nom,niveau,annee_scolaire) VALUES (?,?,?,?)');
            $st->execute([$etab, $nom, $niveau, $annee]);
            $msg = "La classe « $nom » a été créée.";
        } catch (PDOException $e) {
            $err = 'Erreur : ' . $e->getMessage();
        }
    }
}

// Suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer') {
    $id = (int)($_POST['id_classe'] ?? 0);
    if ($id) {
        $ch = db()->prepare('SELECT id FROM classes WHERE id=? AND id_etablissement=?');
        $ch->execute([$id, $etab]);
        if ($ch->fetch()) {
            db()->prepare('DELETE FROM classes WHERE id=?')->execute([$id]);
            $msg = 'Classe supprimée.';
        }
    }
}

// Liste
$st = db()->prepare('
    SELECT c.*, COUNT(e.id_utilisateur) AS nb_eleves
    FROM classes c
    LEFT JOIN eleves e ON e.id_classe = c.id
    WHERE c.id_etablissement=?
    GROUP BY c.id
    ORDER BY c.niveau, c.nom
');
$st->execute([$etab]);
$classes = $st->fetchAll();

html_start('Gestion des classes');
?>
<div class="container-xl px-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <h1 class="h3 mb-0">Classes de l'établissement</h1>
    <button class="btn btn-violet" data-bs-toggle="modal" data-bs-target="#modalClasse">
      <i class="bi bi-plus-lg me-1"></i>Nouvelle classe
    </button>
  </div>

  <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

  <div class="table-pa">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Nom de la classe</th>
          <th>Niveau</th>
          <th>Année scolaire</th>
          <th>Élèves</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($classes as $cl): ?>
        <tr>
          <td class="fw-semibold"><?= e($cl['nom']) ?></td>
          <td><span class="badge-filiere"><?= e($cl['niveau']) ?></span></td>
          <td><?= e($cl['annee_scolaire']) ?></td>
          <td><?= (int)$cl['nb_eleves'] ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Supprimer cette classe et désassigner ses élèves ?')">
              <input type="hidden" name="action"    value="supprimer">
              <input type="hidden" name="id_classe" value="<?= $cl['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$classes): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">Aucune classe créée.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal ajout classe -->
<div class="modal fade" id="modalClasse" tabindex="-1" aria-label="Nouvelle classe">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="action" value="ajouter">
        <div class="modal-header">
          <h2 class="modal-title h5">Créer une classe</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nom de la classe *</label>
            <input type="text" class="form-control" name="nom" placeholder="Ex : 3e A, Terminale C" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Niveau *</label>
            <select class="form-select" name="niveau" required>
              <option value="">— Choisir —</option>
              <option value="3e">3e</option>
              <option value="2nde">2nde</option>
              <option value="1ere">1ère</option>
              <option value="terminale">Terminale</option>
              <option value="bachelier">Post-bac / Bachelier</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Année scolaire</label>
            <input type="text" class="form-control" name="annee_scolaire" value="2025-2026">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-violet" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-violet">Créer</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php html_end(); ?>
