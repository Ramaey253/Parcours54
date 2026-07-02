<?php
/**
 * TEST RAPIDE - Vérifie si ParcoursAvenir fonctionne
 * Accédez à: http://localhost/Hackathon2026/parcouravenir/public/test.php
 * 
 * Ce fichier teste:
 * 1. La connexion MySQL
 * 2. Les données démo
 * 3. Les chemins des fichiers
 * 4. La fonction de connexion utilisateur
 */
define('PA_APP', true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test ParcoursAvenir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; padding: 2rem; }
        .container { max-width: 600px; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
        .test-item { padding: 1rem; margin-bottom: 1rem; border-left: 4px solid #ddd; background: #f9f9f9; }
        .test-item.pass { border-left-color: #28a745; background: #d4edda; }
        .test-item.fail { border-left-color: #dc3545; background: #f8d7da; }
        .test-item.warn { border-left-color: #ffc107; background: #fff3cd; }
        .status { font-weight: bold; font-size: 1.1rem; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">🔧 Test ParcoursAvenir</h1>
        
        <?php
        // Test 1: Charger config
        try {
            require_once __DIR__ . '/../config/app.php';
            $test1_pass = true;
            $test1_msg = "Configuration chargée avec succès";
        } catch (Exception $e) {
            $test1_pass = false;
            $test1_msg = $e->getMessage();
        }
        
        // Test 2: Connexion MySQL
        try {
            $pdo = db();
            $test2_pass = true;
            $test2_msg = "Connecté à MySQL (parcoursavenir)";
        } catch (Exception $e) {
            $test2_pass = false;
            $test2_msg = "Impossible de se connecter: " . $e->getMessage();
        }
        
        // Test 3: Vérifier la table utilisateurs
        $test3_pass = false;
        $test3_msg = "Table non trouvée";
        if ($test2_pass) {
            try {
                $st = $pdo->query('SELECT COUNT(*) as cnt FROM utilisateurs');
                $result = $st->fetch();
                $count = $result['cnt'] ?? 0;
                if ($count > 0) {
                    $test3_pass = true;
                    $test3_msg = "{$count} utilisateur(s) trouvé(s)";
                } else {
                    $test3_pass = false;
                    $test3_msg = "Aucun utilisateur. Importer parcoursavenir.sql";
                }
            } catch (Exception $e) {
                $test3_msg = "Erreur: " . $e->getMessage();
            }
        }
        
        // Test 4: Vérifier les fichiers
        $files_ok = true;
        $missing_files = [];
        $files = [
            '../config/app.php',
            '../src/auth.php',
            '../src/layout.php',
            './assets/css/style.css',
            './assets/js/app.js',
        ];
        foreach ($files as $f) {
            if (!file_exists(__DIR__ . '/' . $f)) {
                $files_ok = false;
                $missing_files[] = $f;
            }
        }
        $test4_pass = $files_ok;
        $test4_msg = $files_ok ? "Tous les fichiers présents" : "Fichiers manquants: " . implode(", ", $missing_files);
        
        // Test 5: Vérifier les comptes démo
        $test5_pass = false;
        $test5_msg = "";
        if ($test2_pass && $test3_pass) {
            try {
                $st = $pdo->query('SELECT email, role FROM utilisateurs LIMIT 10');
                $users = $st->fetchAll();
                if (count($users) > 0) {
                    $test5_pass = true;
                    $test5_msg = implode(", ", array_map(fn($u) => $u['email'], $users));
                } else {
                    $test5_msg = "Aucun utilisateur";
                }
            } catch (Exception $e) {
                $test5_msg = "Erreur: " . $e->getMessage();
            }
        } else {
            $test5_msg = "BDD non accessible";
        }
        
        // Afficher les résultats
        $tests = [
            ['Config', $test1_pass, $test1_msg],
            ['MySQL', $test2_pass, $test2_msg],
            ['Table utilisateurs', $test3_pass, $test3_msg],
            ['Fichiers', $test4_pass, $test4_msg],
            ['Comptes disponibles', $test5_pass, $test5_msg],
        ];
        
        foreach ($tests as [$name, $pass, $msg]) {
            $class = $pass ? 'pass' : ($name === 'Comptes disponibles' && !$test2_pass ? 'warn' : 'fail');
            $status = $pass ? '✓' : '✗';
            echo "<div class='test-item $class'>";
            echo "<div class='status'>$status $name</div>";
            echo "<div class='small text-muted'>$msg</div>";
            echo "</div>";
        }
        
        // Résumé
        $all_pass = $test1_pass && $test2_pass && $test3_pass && $test4_pass && $test5_pass;
        echo "<hr>";
        if ($all_pass) {
            echo "<div class='alert alert-success'>✓ Tout semble fonctionner! <a href='" . BASE_URL . "/connexion.php'>Aller à la connexion →</a></div>";
        } else {
            echo "<div class='alert alert-warning'>";
            echo "<strong>⚠ Problèmes détectés</strong><br>";
            if (!$test2_pass) {
                echo "→ Vérifiez que MySQL est démarré dans XAMPP<br>";
            }
            if (!$test3_pass) {
                echo "→ Importez parcoursavenir.sql via phpMyAdmin<br>";
            }
            if (!$test4_pass) {
                echo "→ Vérifiez que tous les fichiers sont présents<br>";
            }
            echo "</div>";
        }
        ?>
        
        <hr>
        <p class="text-muted small">
            <a href="<?= BASE_URL ?>/connexion.php">← Retour à la connexion</a>
        </p>
    </div>
</body>
</html>
