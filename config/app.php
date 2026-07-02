<?php
// ================================================================
// config/app.php — Configuration centrale de ParcoursAvenir
// ================================================================
// Ce fichier est chargé en PREMIER par chaque page du site.
// Il démarre la session, connecte la base de données, et calcule
// BASE_URL automatiquement (quel que soit le nom du dossier dans
// htdocs — c'est pourquoi l'erreur "Not Found" est corrigée).
// ================================================================

if (!defined('PA_APP')) { define('PA_APP', true); }

// --- 1. SESSION SÉCURISÉE ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,   // JavaScript ne peut pas lire le cookie
        'samesite' => 'Lax',  // Protection CSRF de base
        'secure'   => false,  // Mettre à true en HTTPS (production)
    ]);
    session_start();
}

// --- 2. BASE_URL AUTO-DÉTECTÉE ---
// On calcule l'URL de base à partir du chemin réel de la page.
// La méthode ci-dessous est robuste même si le dossier dans htdocs
// contient des espaces ou des caractères spéciaux (ex: "Hackathon 2026").
// On prend le dossier du script en cours, puis on remonte jusqu'à "public/".
$_script_parts = explode('/', str_replace('\\', '/', $_SERVER['SCRIPT_NAME']));
$_public_parts = [];
foreach ($_script_parts as $_part) {
    $_public_parts[] = $_part;
    if (strtolower($_part) === 'public') break;
}
define('BASE_URL', rtrim(implode('/', $_public_parts), '/'));

// --- 3. CONNEXION MYSQL VIA PDO ---
// PDO est la méthode moderne et sécurisée de parler à MySQL en PHP.
// Elle empêche les "injections SQL" (une attaque qui permet de
// voler ou modifier une base de données).
define('DB_HOST', 'localhost');
define('DB_NAME', 'parcoursavenir');
define('DB_USER', 'root');   // Changer en production
define('DB_PASS', '');       // Changer en production

function db(): PDO {
    // On crée la connexion une seule fois et on la réutilise
    // (patron de conception "Singleton").
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            // On n'affiche pas l'erreur technique à l'utilisateur
            // (ça donnerait des infos à un attaquant potentiel).
            error_log('Erreur BDD : ' . $e->getMessage());
            die('<div style="font-family:sans-serif;padding:2rem;color:#721c24;background:#f8d7da;border-radius:8px;max-width:500px;margin:3rem auto">
                <strong>Impossible de se connecter à la base de données.</strong><br>
                Vérifie que MySQL est démarré dans XAMPP et que la base
                <em>parcoursavenir</em> a bien été importée.
            </div>');
        }
    }
    return $pdo;
}

// --- 4. CLÉ API GEMINI ---

// Coller la clé ci-dessous entre les guillemets.
define('GEMINI_API_KEY', '');  // ← COLLER LA CLÉ ICI (moteur d'orientation)

// Clé dédiée au chatbot de conseils d'étude (2nde/1ère), séparée pour isoler
// son quota et pouvoir la couper/suivre indépendamment du moteur d'orientation.
// Si laissée vide, le chatbot retombera automatiquement sur GEMINI_API_KEY.
define('CHATBOT_GEMINI_API_KEY', '');  // ← COLLER LA 2E CLÉ ICI

// --- 5. AFFICHAGE DES ERREURS (désactiver en production) ---
error_reporting(E_ALL);
ini_set('display_errors', '1');
