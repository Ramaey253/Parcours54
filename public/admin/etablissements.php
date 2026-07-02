<?php
define('PA_APP', true);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

require_login();
require_role(['admin']);
$u = user();
$id_etab = $u['id_etablissement'];

$action = $_GET['action'] ?? 'list';
$msg = '';

// Créer un établissement
if ($_POST['action'] ?? '' === 'create_etab') {
    $nom = trim($_POST['nom'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $region = trim($_POST['region'] ?? '');
    
    if (!$nom || !$code || !$ville) {
        $msg = '<div class="alert alert-warning">Merci de remplir tous les champs obligatoires.</div>';
    } else {
        try {
            $st = db()->prepare('INSERT INTO etablissements (nom, code, ville, region) VALUES (?,?,?,?)');
            $st->execute([$nom, $code, $ville, $region]);
            $msg = '<div class="alert alert-success">✓ Établissement créé avec succès.</div>';
        } catch (Exception $e) {
            $msg = '<div class="alert alert-danger">Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

html_start('Gestion des Établissements');
?>
<div class="container-xl px-3">
  <div class="mb-4">
    <h1 class="h3">Gestion des Établissements</h1>
    <p class="text-muted">Créez et gérez les établissements d'orientation.</p>
  </div>

  <?= $msg ?>

  <!-- Onglets -->
  <div class="nav nav-tabs mb-4" role="tablist">
    <button class="nav-link <?= $action === 'list' ? 'active' : '' ?>" 
            onclick="location.href='?action=list'">
      <i class="bi bi-list me-1"></i>Liste des établissements
    </button>
    <button class="nav-link <?= $action === 'create' ? 'active' : '' ?>" 
            onclick="location.href='?action=create'">
      <i class="bi bi-plus-circle me-1"></i>Créer un établissement
    </button>
  </div>

  <?php if ($action === 'create'): ?>
  <!-- Formulaire création -->
  <div class="card-pa">
    <form method="post">
      <input type="hidden" name="action" value="create_etab">
      
      <div class="mb-3">
        <label class="form-label fw-semibold">Nom de l'établissement *</label>
        <input type="text" class="form-control" name="nom" placeholder="Ex: ENS Yaoundé I" required>
      </div>
      
      <div class="mb-3">
        <label class="form-label fw-semibold">Code *</label>
        <input type="text" class="form-control" name="code" placeholder="Ex: ENS-YDE1" required>
      </div>
      
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label fw-semibold">Ville *</label>
          <input type="text" class="form-control" name="ville" placeholder="Ex: Yaoundé" required>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label fw-semibold">Région</label>
          <input type="text" class="form-control" name="region" placeholder="Ex: Centre">
        </div>
      </div>
      
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-violet">
          <i class="bi bi-check-circle me-1"></i>Créer
        </button>
        <a href="?action=list" class="btn btn-outline-secondary">Annuler</a>
      </div>
    </form>
  </div>

  <?php else: ?>
  <!-- Liste -->
  <?php
  try {
    $st = db()->query('SELECT * FROM etablissements ORDER BY nom');
    $etabs = $st->fetchAll();
  } catch (Exception $e) {
    $etabs = [];
  }
  ?>
  
  <?php if (empty($etabs)): ?>
    <div class="card-pa plain text-center py-5">
      <i class="bi bi-inbox fs-1 text-muted mb-3 d-block"></i>
      <p class="text-muted">Aucun établissement créé pour le moment.</p>
      <a href="?action=create" class="btn btn-violet mt-2">
        <i class="bi bi-plus-circle me-1"></i>Créer le premier
      </a>
    </div>
  <?php else: ?>
    <div class="table-pa">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Code</th>
            <th>Ville</th>
            <th>Région</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($etabs as $e): ?>
          <tr>
            <td><strong><?= e($e['nom']) ?></strong></td>
            <td><code><?= e($e['code']) ?></code></td>
            <td><?= e($e['ville']) ?></td>
            <td><?= e($e['region'] ?? '-') ?></td>
            <td>
              <div class="btn-group btn-group-sm">
                <a href="?action=edit&id=<?= $e['id'] ?>" class="btn btn-outline-secondary" title="Modifier">
                  <i class="bi bi-pencil"></i>
                </a>
                <a href="?action=delete&id=<?= $e['id'] ?>" class="btn btn-outline-danger" 
                   onclick="return confirm('Supprimer cet établissement?');" title="Supprimer">
                  <i class="bi bi-trash"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php endif; ?>

</div>
<?php html_end(); ?>
