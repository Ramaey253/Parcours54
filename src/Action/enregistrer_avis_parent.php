<?php
// ================================================================
// src/Action/enregistrer_avis_parent.php
// Enregistre l'orientation que le parent avait en tête pour son
// enfant, afin de pouvoir la comparer concrètement à la
// recommandation générée par le quiz (plutôt qu'un message générique).
// ================================================================
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';

require_login();
require_role(['parent']);
$u = user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/parent/dashboard.php');
    exit;
}

$id_eleve  = (int)($_POST['id_eleve'] ?? 0);
$avis_texte = trim($_POST['avis_texte'] ?? '');

// Sécurité : ce parent a-t-il bien le droit de parler pour cet enfant ?
if ($id_eleve && parent_peut_voir($id_eleve) && $avis_texte !== '') {
    $avis_texte = mb_substr($avis_texte, 0, 255);
    $st = db()->prepare('
        INSERT INTO avis_parents (id_parent, id_eleve, avis_texte)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE avis_texte = VALUES(avis_texte), maj_le = NOW()
    ');
    $st->execute([$u['id'], $id_eleve, $avis_texte]);
}

header('Location: ' . BASE_URL . '/parent/dashboard.php?enfant=' . $id_eleve);
exit;
