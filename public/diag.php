<?php
/**
 * PAGE DE DIAGNOSTIC — Vérifier que tout fonctionne
 * À accéder via http://localhost/Hackathon2026/parcouravenir/public/diag.php
 * À SUPPRIMER EN PRODUCTION
 */
define('PA_APP', true);
require_once __DIR__ . '/../config/app.php';

echo '<h1>Diagnostic ParcoursAvenir</h1>';
echo '<hr>';

// 1. Vérifier la base de données
echo '<h2>1. Connexion à la base de données</h2>';
try {
    $pdo = db();
    echo '<p style="color:green;">✓ Connecté à MySQL avec succès</p>';
} catch (Exception $e) {
    echo '<p style="color:red;">✗ Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    die();
}

// 2. Vérifier la table utilisateurs
echo '<h2>2. Table utilisateurs</h2>';
try {
    $st = $pdo->query('SELECT COUNT(*) as cnt FROM utilisateurs');
    $result = $st->fetch();
    $count = $result['cnt'] ?? 0;
    echo "<p style=\"color:green;\">✓ {$count} utilisateurs trouvés</p>";
    
    if ($count > 0) {
        echo '<h3>Utilisateurs disponibles:</h3><ul>';
        $st2 = $pdo->query('SELECT email, role FROM utilisateurs ORDER BY role');
        while ($user = $st2->fetch()) {
            echo "<li><strong>{$user['email']}</strong> ({$user['role']})</li>";
        }
        echo '</ul>';
    } else {
        echo '<p style="color:orange;">⚠ Aucun utilisateur trouvé. Importer la base de données via phpMyAdmin</p>';
    }
} catch (Exception $e) {
    echo '<p style="color:red;">✗ Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

// 3. Tester un hash de mot de passe
echo '<h2>3. Vérification du mot de passe démo</h2>';
echo '<p>Mot de passe démo: <code>demo1234</code></p>';
$hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
$is_valid = password_verify('demo1234', $hash);
if ($is_valid) {
    echo '<p style="color:green;">✓ Le mot de passe démo correspond au hash</p>';
} else {
    echo '<p style="color:red;">✗ Le mot de passe démo NE correspond PAS au hash</p>';
}

// 4. Vérifier les fichiers clés
echo '<h2>4. Fichiers clés</h2>';
$files = [
    'config/app.php' => __DIR__ . '/../config/app.php',
    'src/auth.php' => __DIR__ . '/../src/auth.php',
    'src/layout.php' => __DIR__ . '/../src/layout.php',
    'assets/css/style.css' => __DIR__ . '/../public/assets/css/style.css',
    'assets/js/app.js' => __DIR__ . '/../public/assets/js/app.js',
];
foreach ($files as $name => $path) {
    if (file_exists($path)) {
        echo "<p style=\"color:green;\">✓ {$name}</p>";
    } else {
        echo "<p style=\"color:red;\">✗ {$name} MANQUANT</p>";
    }
}

// 5. Vérifier BASE_URL
echo '<h2>5. Configuration</h2>';
echo '<p>BASE_URL = <code>' . htmlspecialchars(BASE_URL) . '</code></p>';
echo '<p>DB_HOST = <code>' . htmlspecialchars(DB_HOST) . '</code></p>';
echo '<p>DB_NAME = <code>' . htmlspecialchars(DB_NAME) . '</code></p>';
echo '<p>DB_USER = <code>' . htmlspecialchars(DB_USER) . '</code></p>';

// 6. Essayer une connexion
echo '<h2>6. Test de connexion</h2>';
if ($count > 0) {
    echo '<p><strong>Essayez de vous connecter avec:</strong></p>';
    echo '<ul>';
    echo '<li>Email: <code>admin@lby.cm</code> | Mot de passe: <code>demo1234</code></li>';
    echo '</ul>';
}

echo '<hr>';
echo '<p><a href="' . BASE_URL . '/connexion.php">← Retour à la connexion</a></p>';
?>
