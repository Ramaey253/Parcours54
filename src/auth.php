<?php
// ================================================================
// src/auth.php — Authentification & contrôle d'accès
// ================================================================
if (!defined('PA_APP')) die('Accès interdit');

// ----------------------------------------------------------------
// CONNEXION
// ----------------------------------------------------------------
function auth_login(string $email, string $mdp): bool {
    try {
        $st = db()->prepare('SELECT * FROM utilisateurs WHERE email = ? AND actif = 1 LIMIT 1');
        $st->execute([strtolower(trim($email))]);
        $user = $st->fetch();

        if (!$user || !password_verify($mdp, $user['mot_de_passe'])) {
            return false;
        }

        // On stocke en session uniquement ce qu'on a besoin
        $_SESSION['user'] = [
            'id'               => $user['id'],
            'id_etablissement' => $user['id_etablissement'],
            'role'             => $user['role'],
            'nom'              => $user['nom'],
            'prenom'           => $user['prenom'],
            'email'            => $user['email'],
        ];
        return true;
    } catch (Exception $e) {
        error_log('Erreur connexion: ' . $e->getMessage());
        return false;
    }
}

// ----------------------------------------------------------------
// DÉCONNEXION
// ----------------------------------------------------------------
function auth_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ----------------------------------------------------------------
// UTILISATEUR CONNECTÉ
// ----------------------------------------------------------------
function user(): ?array {
    return $_SESSION['user'] ?? null;
}

// ----------------------------------------------------------------
// GARDES D'ACCÈS
// ----------------------------------------------------------------
function require_login(): void {
    $u = user();
    if (!$u) {
        header('Location: ' . BASE_URL . '/connexion.php');
        exit;
    }
    // Sécurité : la session peut contenir un id_eleve qui n'existe plus
    // en base (compte supprimé, table réinitialisée pendant les tests,
    // etc.). Sans ce contrôle, les INSERT liés (ex: table quiz avec sa
    // contrainte fk_quiz_eleve) plantent avec une PDOException au lieu
    // de renvoyer proprement l'utilisateur se reconnecter.
    static $dejaVerifie = false;
    if (!$dejaVerifie) {
        $dejaVerifie = true;
        $st = db()->prepare('SELECT 1 FROM utilisateurs WHERE id = ? AND actif = 1 LIMIT 1');
        $st->execute([$u['id']]);
        if (!$st->fetch()) {
            session_unset();
            session_destroy();
            header('Location: ' . BASE_URL . '/connexion.php?msg=session_expiree');
            exit;
        }
    }
}

function require_role(array $roles): void {
    $u = user();
    if (!$u || !in_array($u['role'], $roles, true)) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

// Vérifie qu'un parent peut voir un élève précis
function parent_peut_voir(int $idEleve): bool {
    $u = user();
    if (!$u) return false;
    $st = db()->prepare('SELECT 1 FROM parents_eleves WHERE id_parent=? AND id_eleve=?');
    $st->execute([$u['id'], $idEleve]);
    return (bool) $st->fetch();
}

// Vérifie qu'un conseiller peut voir une classe précise
function conseiller_peut_voir_classe(int $idClasse): bool {
    $u = user();
    if (!$u) return false;
    // Vérifier l'accès complet
    $st = db()->prepare('SELECT acces_complet FROM conseillers WHERE id_utilisateur=?');
    $st->execute([$u['id']]);
    $c = $st->fetch();
    if (!$c) return false;
    if ($c['acces_complet']) return true;
    // Vérifier les classes assignées
    $st2 = db()->prepare('SELECT 1 FROM conseillers_classes WHERE id_conseiller=? AND id_classe=?');
    $st2->execute([$u['id'], $idClasse]);
    return (bool) $st2->fetch();
}
