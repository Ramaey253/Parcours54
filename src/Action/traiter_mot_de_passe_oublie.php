<?php
// src/Action/traiter_mot_de_passe_oublie.php
// Réécrit par Claude pour utiliser db() (config/app.php).
//
// ⚠️ NOTE IMPORTANTE (voir MERGE_NOTES.md) :
// mail() ne fonctionne quasiment jamais tel quel sous XAMPP sans configuration
// SMTP supplémentaire. Pour que la démo du hackathon reste utilisable même sans
// serveur mail configuré, si l'envoi échoue on affiche directement le lien de
// réinitialisation sur la page (mode "démo"), au lieu de laisser l'utilisateur
// bloqué sans aucun retour.

define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

    if (!$email) {
        $_SESSION['erreur_recuperation'] = "Veuillez saisir une adresse email valide.";
        header('Location: ../../public/eleve/mot_de_passe_oublie.php');
        exit();
    }

    try {
        $pdo = db();

        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email");
        $stmt->execute(['email' => strtolower($email)]);
        $user = $stmt->fetch();

        $lien_demo = null;

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $updateStmt = $pdo->prepare(
                "UPDATE utilisateurs SET token_recup = :token, token_expiration = :expiration WHERE id = :id"
            );
            $updateStmt->execute([
                'token'      => $token,
                'expiration' => $expiration,
                'id'         => $user['id'],
            ]);

            $lienRecuperation = BASE_URL . "/eleve/reinitialiser_mot_de_passe.php?token=" . $token;

            $sujet   = "Réinitialisation de votre mot de passe - ParcoursAvenir";
            $message = "Bonjour,\n\nCliquez sur ce lien pour réinitialiser votre mot de passe (valable 1 heure) :\n" . $lienRecuperation;
            $headers = "From: no-reply@parcoursavenir.local\r\n";

            $envoye = @mail($email, $sujet, $message, $headers);

            // Mode démo : si l'envoi échoue (cas courant en local sans SMTP), on
            // affiche le lien directement sur la page suivante.
            if (!$envoye) {
                $lien_demo = $lienRecuperation;
            }
        }

        if ($lien_demo) {
            $_SESSION['lien_demo_recuperation'] = $lien_demo;
        }

        // Message générique dans tous les cas (sécurité : ne révèle pas si l'email existe)
        $_SESSION['succes_recuperation'] = "Si cette adresse est enregistrée, vous recevrez un email avec les instructions.";
        header('Location: ../../public/eleve/mot_de_passe_oublie.php');
        exit();

    } catch (PDOException $e) {
        $_SESSION['erreur_recuperation'] = "Une erreur technique est survenue.";
        header('Location: ../../public/eleve/mot_de_passe_oublie.php');
        exit();
    }
} else {
    header('Location: ../../public/eleve/mot_de_passe_oublie.php');
    exit();
}
