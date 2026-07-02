<?php
// src/Action/recuperer_classes.php
// Endpoint AJAX utilisé par public/eleve/inscription_eleve.php pour remplir
// dynamiquement la liste des classes une fois le code établissement saisi.
// Réécrit par Claude pour utiliser db() (config/app.php) au lieu de config/database.php.

define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';

header('Content-Type: application/json');

$code = trim($_GET['code'] ?? '');

if (empty($code)) {
    echo json_encode(['success' => false, 'classes' => []]);
    exit();
}

try {
    $pdo = db();

    $stmt = $pdo->prepare("SELECT id FROM etablissements WHERE code = ?");
    $stmt->execute([strtoupper($code)]);
    $etab = $stmt->fetch();

    if ($etab) {
        $stmt_classes = $pdo->prepare("SELECT id, nom, niveau FROM classes WHERE id_etablissement = ? ORDER BY nom ASC");
        $stmt_classes->execute([$etab['id']]);
        $classes = $stmt_classes->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'classes' => $classes]);
    } else {
        echo json_encode(['success' => false, 'classes' => []]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
