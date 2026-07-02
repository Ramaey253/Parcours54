<?php
// src/Action/traiter_inscription.php
// Traite le formulaire "Inscrire une école" (public/inscription_ecole.php)
// Réécrit par Claude pour brancher le flux d'Alex sur le moteur commun (db(), auth.php)
// au lieu du fichier config/database.php isolé (supprimé lors de la fusion).

define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupération et nettoyage des données
    $nom_ecole      = trim($_POST['nom_ecole'] ?? '');
    $ville          = trim($_POST['ville'] ?? '');
    $region         = trim($_POST['region'] ?? '');
    $nom_admin      = trim($_POST['nom_admin'] ?? '');
    $prenom_admin   = trim($_POST['prenom_admin'] ?? '');
    $email_admin    = trim($_POST['email_admin'] ?? '');
    $password_admin = $_POST['password_admin'] ?? '';

    // Sauvegarde des données en session pour les réafficher en cas d'erreur
    $_SESSION['form_inputs'] = [
        'nom_ecole'    => $nom_ecole,
        'ville'        => $ville,
        'region'       => $region,
        'nom_admin'    => $nom_admin,
        'prenom_admin' => $prenom_admin,
        'email_admin'  => $email_admin,
    ];

    if (empty($nom_ecole) || empty($ville) || empty($region) || empty($nom_admin) || empty($email_admin) || empty($password_admin)) {
        $_SESSION['erreur_inscription'] = "Veuillez remplir tous les champs obligatoires.";
        header("Location: ../../public/inscription_ecole.php");
        exit();
    }

    try {
        $pdo = db();

        // VÉRIFICATION : Est-ce que l'email est déjà utilisé ?
        $stmt_email = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
        $stmt_email->execute([strtolower($email_admin)]);
        if ($stmt_email->fetchColumn() > 0) {
            $_SESSION['erreur_inscription'] = "Cette adresse email est déjà associée à un compte sur ParcoursAvenir.";
            header("Location: ../../public/inscription_ecole.php");
            exit();
        }

        // GÉNÉRATION AUTOMATIQUE DU CODE ÉTABLISSEMENT
        $nom_clean = strtoupper(iconv('UTF-8', 'ASCII//TRANSLIT', $nom_ecole));
        $nom_clean = preg_replace('/[^A-Z ]/', '', $nom_clean);
        $mots = explode(' ', $nom_clean);
        $initiales = '';
        $exclure = ['DE', 'DU', 'LE', 'LA', 'LES', 'D', 'L', 'LYCEE', 'COLLEGE'];

        foreach ($mots as $mot) {
            if (!empty($mot) && !in_array($mot, $exclure)) {
                $initiales .= $mot[0];
            }
        }
        if (strlen($initiales) < 2) {
            $initiales = substr(str_replace(' ', '', $nom_clean), 0, 3);
        }

        $code_etablissement = $initiales . "2026";

        // Vérification de l'unicité du code
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM etablissements WHERE code = ?");
        $stmt_check->execute([$code_etablissement]);
        if ($stmt_check->fetchColumn() > 0) {
            $code_etablissement .= rand(1, 9);
        }

        $pdo->beginTransaction();

        // Insertion Établissement
        $sql_ecole = "INSERT INTO etablissements (nom, code, ville, region) VALUES (?, ?, ?, ?)";
        $stmt_ecole = $pdo->prepare($sql_ecole);
        $stmt_ecole->execute([$nom_ecole, $code_etablissement, $ville, $region]);

        $id_etablissement = (int) $pdo->lastInsertId();

        // Insertion Administrateur
        $password_hash = password_hash($password_admin, PASSWORD_DEFAULT);
        $role = 'admin';

        $sql_admin = "INSERT INTO utilisateurs (id_etablissement, role, nom, prenom, email, mot_de_passe) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_admin = $pdo->prepare($sql_admin);
        $stmt_admin->execute([$id_etablissement, $role, $nom_admin, $prenom_admin, strtolower($email_admin), $password_hash]);

        $id_admin = (int) $pdo->lastInsertId();

        $pdo->commit();

        // Nettoyage des variables temporaires
        unset($_SESSION['form_inputs']);
        unset($_SESSION['erreur_inscription']);

        // Connexion automatique — on respecte EXACTEMENT la convention de src/auth.php
        // (le tableau $_SESSION['user'], pas des clés à plat comme dans l'ancien code d'Alex)
        $_SESSION['user'] = [
            'id'               => $id_admin,
            'id_etablissement' => $id_etablissement,
            'role'             => $role,
            'nom'              => $nom_admin,
            'prenom'           => $prenom_admin,
            'email'            => strtolower($email_admin),
        ];
        // Gardé en session pour l'affichage sur la page de succès (code à communiquer aux élèves)
        $_SESSION['code_etablissement_cree'] = $code_etablissement;

        header("Location: ../../public/admin/succes_inscription.php");
        exit();

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['erreur_inscription'] = "Une erreur système est survenue : " . $e->getMessage();
        header("Location: ../../public/inscription_ecole.php");
        exit();
    }
} else {
    header("Location: ../../public/inscription_ecole.php");
    exit();
}
