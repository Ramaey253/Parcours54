<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../auth.php';

require_login();
require_role(['eleve']);
$u = user();

$st = db()->prepare('SELECT id_utilisateur FROM eleves WHERE id_utilisateur = ?');
$st->execute([$u['id']]);
$eleve = $st->fetch();
if (!$eleve) {
    header('Location: ' . BASE_URL . '/eleve/mes_notes.php?erreur=1');
    exit;
}
$idEleve = (int)$eleve['id_utilisateur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matiere  = trim($_POST['matiere'] ?? '');
    $sequence = trim($_POST['sequence'] ?? '');
    $note     = $_POST['note'] ?? '';
    $noteMax  = $_POST['note_max'] ?? '20';

    if ($matiere !== '' && $sequence !== '' && is_numeric($note) && is_numeric($noteMax)
        && (float)$note >= 0 && (float)$note <= (float)$noteMax) {
        $st = db()->prepare('INSERT INTO notes (id_eleve, matiere, sequence, note, note_max) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$idEleve, $matiere, $sequence, (float)$note, (float)$noteMax]);
    }
}

header('Location: ' . BASE_URL . '/eleve/mes_notes.php');
exit;
