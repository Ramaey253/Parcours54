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

// Ajout d'un élève
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom    = trim($_POST['nom']    ?? '');
    $email  = strtolower(trim($_POST['email'] ?? ''));
    $mdp    = $_POST['mdp'] ?? '';
    $classe = (int)($_POST['id_classe'] ?? 0);

    if (!$prenom || !$nom || !$email || !$mdp) {
        $err = 'Tous les champs marqués * sont obligatoires.';
    } else {
        try {
            db()->beginTransaction();
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $st = db()->prepare('INSERT INTO utilisateurs (id_etablissement,role,nom,prenom,email,mot_de_passe) VALUES (?,?,?,?,?,?)');
            $st->execute([$etab,'eleve',$nom,$prenom,$email,$hash]);
            $id_u = db()->lastInsertId();
            $st2 = db()->prepare('INSERT INTO eleves (id_utilisateur,id_classe) VALUES (?,?)');
            $st2->execute([$id_u, $classe ?: null]);
            db()->commit();
            $msg = "L'élève $prenom $nom a bien été inscrit.";
        } catch (PDOException $e) {
            db()->rollBack();
            $err = strpos($e->getMessage(), 'Duplicate') !== false
                 ? 'Cet e-mail est déjà utilisé.' : 'Erreur : ' . $e->getMessage();
        }
    }
}

// Suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer') {
    $id = (int)($_POST['id_user'] ?? 0);
    if ($id) {
        // Vérifier que l'élève appartient bien à cet établissement
        $ch = db()->prepare('SELECT id FROM utilisateurs WHERE id=? AND id_etablissement=? AND role="eleve"');
        $ch->execute([$id, $etab]);
        if ($ch->fetch()) {
            db()->prepare('DELETE FROM utilisateurs WHERE id=?')->execute([$id]);
            $msg = 'Élève supprimé.';
        }
    }
}

// Liste des élèves
$st_el = db()->prepare('
    SELECT u.id, u.prenom, u.nom, u.email, c.nom AS classe
    FROM utilisateurs u
    LEFT JOIN eleves e ON e.id_utilisateur = u.id
    LEFT JOIN classes c ON c.id = e.id_classe
    WHERE u.id_etablissement=? AND u.role="eleve"
    ORDER BY u.nom, u.prenom
');
$st_el->execute([$etab]);
$eleves = $st_el->fetchAll();

// Classes pour le formulaire
$st_cl = db()->prepare('SELECT id, nom FROM classes WHERE id_etablissement=? ORDER BY nom');
$st_cl->execute([$etab]);
$classes = $st_cl->fetchAll();

html_start('Gestion des élèves');
?>
<div class="container-xl px-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <h1 class="h3 mb-0">Élèves de l'établissement</h1>
    <button class="btn btn-violet" data-bs-toggle="modal" data-bs-target="#modalEleve">
      <i class="bi bi-plus-lg me-1"></i>Nouvel élève
    </button>
  </div>

  <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

  <div class="table-pa">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Nom</th><th>E-mail</th><th>Classe</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($eleves as $el): ?>
        <tr>
          <td class="fw-semibold"><?= e($el['prenom'].' '.$el['nom']) ?></td>
          <td><?= e($el['email']) ?></td>
          <td><?= e($el['classe'] ?? '—') ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Supprimer cet élève ?')">
              <input type="hidden" name="action" value="supprimer">
              <input type="hidden" name="id_user" value="<?= $el['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$eleves): ?>
        <tr><td colspan="4" class="text-center text-muted py-4">Aucun élève inscrit.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal ajout élève -->
<div class="modal fade" id="modalEleve" tabindex="-1" aria-label="Ajouter un élève">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="action" value="ajouter">
        <div class="modal-header">
          <h2 class="modal-title h5">Inscrire un élève</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label fw-semibold">Prénom *</label>
              <input type="text" class="form-control" name="prenom" required>
            </div>
            <div class="col-6">
              <label class="form-label fw-semibold">Nom *</label>
              <input type="text" class="form-control" name="nom" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">E-mail *</label>
              <input type="email" class="form-control" name="email" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Mot de passe temporaire *</label>
              <input type="password" class="form-control" name="mdp" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Classe</label>
              <select class="form-select" name="id_classe">
                <option value="">— Non assignée —</option>
                <?php foreach ($classes as $cl): ?>
                <option value="<?= $cl['id'] ?>"><?= e($cl['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-violet" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-violet">Inscrire</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php html_end(); ?>
