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

// Ajout conseiller
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {
    $prenom       = trim($_POST['prenom'] ?? '');
    $nom          = trim($_POST['nom']    ?? '');
    $email        = strtolower(trim($_POST['email'] ?? ''));
    $mdp          = $_POST['mdp']    ?? '';
    $acces_complet = isset($_POST['acces_complet']) ? 1 : 0;
    $classes_ids   = array_map('intval', (array)($_POST['classes'] ?? []));

    if (!$prenom || !$nom || !$email || !$mdp) {
        $err = 'Tous les champs * sont obligatoires.';
    } else {
        try {
            db()->beginTransaction();
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $st = db()->prepare('INSERT INTO utilisateurs (id_etablissement,role,nom,prenom,email,mot_de_passe) VALUES (?,?,?,?,?,?)');
            $st->execute([$etab,'conseiller',$nom,$prenom,$email,$hash]);
            $id_u = db()->lastInsertId();
            db()->prepare('INSERT INTO conseillers (id_utilisateur,acces_complet) VALUES (?,?)')->execute([$id_u,$acces_complet]);
            if (!$acces_complet) {
                foreach ($classes_ids as $id_cl) {
                    if ($id_cl) {
                        db()->prepare('INSERT INTO conseillers_classes (id_conseiller,id_classe) VALUES (?,?)')->execute([$id_u,$id_cl]);
                    }
                }
            }
            db()->commit();
            $msg = "Le conseiller $prenom $nom a été créé.";
        } catch (PDOException $e) {
            db()->rollBack();
            $err = strpos($e->getMessage(),'Duplicate') !== false ? 'Cet e-mail est déjà utilisé.' : $e->getMessage();
        }
    }
}

// Suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer') {
    $id = (int)($_POST['id_user'] ?? 0);
    if ($id) {
        $ch = db()->prepare('SELECT id FROM utilisateurs WHERE id=? AND id_etablissement=? AND role="conseiller"');
        $ch->execute([$id,$etab]);
        if ($ch->fetch()) {
            db()->prepare('DELETE FROM utilisateurs WHERE id=?')->execute([$id]);
            $msg = 'Conseiller supprimé.';
        }
    }
}

// Liste des conseillers
$st = db()->prepare('
    SELECT u.id, u.prenom, u.nom, u.email, c.acces_complet
    FROM utilisateurs u
    JOIN conseillers c ON c.id_utilisateur = u.id
    WHERE u.id_etablissement=?
    ORDER BY u.nom, u.prenom
');
$st->execute([$etab]);
$conseillers = $st->fetchAll();

// Classes pour les assignations
$st_cl = db()->prepare('SELECT id, nom FROM classes WHERE id_etablissement=? ORDER BY nom');
$st_cl->execute([$etab]);
$classes = $st_cl->fetchAll();

// Classes assignées par conseiller
$assignations = [];
foreach ($conseillers as $cons) {
    $sta = db()->prepare('SELECT id_classe FROM conseillers_classes WHERE id_conseiller=?');
    $sta->execute([$cons['id']]);
    $assignations[$cons['id']] = array_column($sta->fetchAll(), 'id_classe');
}

html_start('Gestion des conseillers');
?>
<div class="container-xl px-3">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <h1 class="h3 mb-0">Conseillers d'orientation</h1>
    <button class="btn btn-violet" data-bs-toggle="modal" data-bs-target="#modalConseiller">
      <i class="bi bi-plus-lg me-1"></i>Nouveau conseiller
    </button>
  </div>

  <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

  <div class="table-pa">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Conseiller</th>
          <th>E-mail</th>
          <th>Périmètre d'accès</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($conseillers as $cons): ?>
        <tr>
          <td class="fw-semibold"><?= e($cons['prenom'].' '.$cons['nom']) ?></td>
          <td><?= e($cons['email']) ?></td>
          <td>
            <?php if ($cons['acces_complet']): ?>
              <span class="badge-filiere">
                <i class="bi bi-globe me-1"></i>Établissement complet
              </span>
            <?php else:
              $ids_cl = $assignations[$cons['id']] ?? [];
              foreach ($classes as $cl):
                if (in_array($cl['id'], $ids_cl)): ?>
              <span class="badge-filiere me-1"><?= e($cl['nom']) ?></span>
              <?php endif;
              endforeach;
              if (!$ids_cl): ?>
              <span class="text-muted small">Aucune classe assignée</span>
              <?php endif; ?>
            <?php endif; ?>
          </td>
          <td>
            <form method="post" onsubmit="return confirm('Supprimer ce conseiller ?')">
              <input type="hidden" name="action"  value="supprimer">
              <input type="hidden" name="id_user" value="<?= $cons['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$conseillers): ?>
        <tr><td colspan="4" class="text-center text-muted py-4">Aucun conseiller créé.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal ajout conseiller -->
<div class="modal fade" id="modalConseiller" tabindex="-1" aria-label="Nouveau conseiller">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="action" value="ajouter">
        <div class="modal-header">
          <h2 class="modal-title h5">Créer un conseiller</h2>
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
              <label class="form-label fw-semibold">Mot de passe *</label>
              <input type="password" class="form-control" name="mdp" required>
            </div>
            <div class="col-12">
              <hr class="my-1">
              <label class="form-label fw-semibold">Périmètre d'accès</label>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="acces_complet"
                       id="acces_complet" value="1"
                       onchange="document.getElementById('classes_list').classList.toggle('d-none', this.checked)">
                <label class="form-check-label fw-semibold" for="acces_complet">
                  Accès à l'établissement complet
                </label>
              </div>
              <div id="classes_list">
                <p class="small text-muted mb-2">Classes assignées (laisser vide = aucune) :</p>
                <?php foreach ($classes as $cl): ?>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox"
                         name="classes[]" value="<?= $cl['id'] ?>"
                         id="cl_<?= $cl['id'] ?>">
                  <label class="form-check-label" for="cl_<?= $cl['id'] ?>">
                    <?= e($cl['nom']) ?>
                  </label>
                </div>
                <?php endforeach; ?>
                <?php if (!$classes): ?>
                <p class="small text-muted">Aucune classe disponible. <a href="<?= BASE_URL ?>/admin/classes.php">Créer des classes d'abord.</a></p>
                <?php endif; ?>
              </div>
            </div>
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
