<?php
// src/Action/traiter_inscription_eleve.php
// Traite le formulaire "Créer un compte élève" (public/eleve/inscription_eleve.php)
// Réécrit par Claude pour brancher le flux d'Alex sur le moteur commun (db(), auth.php).

define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $code_etablissement = strtoupper(trim($_POST['code_etablissement'] ?? ''));
    $id_classe = (int) ($_POST['id_classe'] ?? 0);
    $nom       = trim($_POST['nom'] ?? '');
    $prenom    = trim($_POST['prenom'] ?? '');
    $sexe      = trim($_POST['sexe'] ?? '');
    $ville     = trim($_POST['ville'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['mot_de_passe'] ?? '';

    $_SESSION['inputs_eleve'] = [
        'code_etablissement' => $code_etablissement,
        'nom'                => $nom,
        'prenom'             => $prenom,
        'ville'              => $ville,
        'email'              => $email,
    ];

    if (empty($code_etablissement) || empty($id_classe) || empty($nom) || empty($prenom) || empty($email) || empty($password)) {
        $_SESSION['erreur_eleve'] = "Tous les champs obligatoires doivent être remplis.";
        header("Location: ../../public/eleve/inscription_eleve.php");
        exit();
    }

    try {
        $pdo = db();

        // 1. L'email existe-t-il déjà ?
        $stmt_email = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
        $stmt_email->execute([strtolower($email)]);
        if ($stmt_email->fetchColumn() > 0) {
            $_SESSION['erreur_eleve'] = "Cette adresse email est déjà utilisée par un autre compte.";
            header("Location: ../../public/eleve/inscription_eleve.php");
            exit();
        }

        // 2. Établissement correspondant au code
        $stmt_etab = $pdo->prepare("SELECT id FROM etablissements WHERE code = ?");
        $stmt_etab->execute([$code_etablissement]);
        $etab = $stmt_etab->fetch();

        if (!$etab) {
            $_SESSION['erreur_eleve'] = "Le code établissement fourni est invalide.";
            header("Location: ../../public/eleve/inscription_eleve.php");
            exit();
        }

        $id_etablissement = (int) $etab['id'];

        // 3. Vérifier que la classe appartient bien à cet établissement (sécurité)
        $stmt_classe = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND id_etablissement = ?");
        $stmt_classe->execute([$id_classe, $id_etablissement]);
        if (!$stmt_classe->fetch()) {
            $_SESSION['erreur_eleve'] = "La classe sélectionnée n'existe pas pour cet établissement.";
            header("Location: ../../public/eleve/inscription_eleve.php");
            exit();
        }

        $pdo->beginTransaction();

        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'eleve';

        $sql_user = "INSERT INTO utilisateurs (id_etablissement, role, nom, prenom, email, mot_de_passe) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_user = $pdo->prepare($sql_user);
        $stmt_user->execute([$id_etablissement, $role, $nom, $prenom, strtolower($email), $password_hash]);

        $id_utilisateur = (int) $pdo->lastInsertId();

        $sql_eleve = "INSERT INTO eleves (id_utilisateur, id_classe, sexe, ville) VALUES (?, ?, ?, ?)";
        $stmt_eleve = $pdo->prepare($sql_eleve);
        $stmt_eleve->execute([$id_utilisateur, $id_classe, $sexe, $ville]);

        $pdo->commit();

        unset($_SESSION['inputs_eleve']);
        unset($_SESSION['erreur_eleve']);

        // Connexion automatique — convention $_SESSION['user'] de src/auth.php
        $_SESSION['user'] = [
            'id'               => $id_utilisateur,
            'id_etablissement' => $id_etablissement,
            'role'             => $role,
            'nom'              => $nom,
            'prenom'           => $prenom,
            'email'            => strtolower($email),
        ];

        // Direction : le quiz de profilage (même page que pour les élèves créés par l'admin)
        header("Location: ../../public/eleve/quiz.php");
        exit();

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['erreur_eleve'] = "Une erreur technique est survenue : " . $e->getMessage();
        header("Location: ../../public/eleve/inscription_eleve.php");
        exit();
    }
} else {
    header("Location: ../../public/eleve/inscription_eleve.php");
    exit();
}
