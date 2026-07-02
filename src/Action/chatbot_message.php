<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../ia.php';

header('Content-Type: application/json; charset=utf-8');

require_login();
require_role(['eleve']);
$u = user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erreur' => 'Méthode non autorisée']);
    exit;
}

$message = trim($_POST['message'] ?? '');
if ($message === '' || mb_strlen($message) > 1000) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Message invalide']);
    exit;
}

// On retrouve l'id_eleve (table eleves) à partir de l'utilisateur connecté
$st = db()->prepare('SELECT id_utilisateur FROM eleves WHERE id_utilisateur = ?');
$st->execute([$u['id']]);
$eleve = $st->fetch();
if (!$eleve) {
    http_response_code(400);
    echo json_encode(['erreur' => 'Profil élève introuvable']);
    exit;
}
$idEleve = (int)$eleve['id_utilisateur'];

enregistrer_message_chatbot($idEleve, 'eleve', $message);

$historique = charger_historique_chatbot($idEleve);
$reponse = chatbot_repondre($idEleve, $u['prenom'], $historique);

enregistrer_message_chatbot($idEleve, 'coach', $reponse);

echo json_encode(['reponse' => $reponse], JSON_UNESCAPED_UNICODE);
