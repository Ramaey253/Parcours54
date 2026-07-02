<?php
session_start();
$erreur = $_SESSION['erreur_eleve'] ?? null;
$inputs = $_SESSION['inputs_eleve'] ?? [];
unset($_SESSION['erreur_eleve'], $_SESSION['inputs_eleve']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Élève - ParcoursAvenir</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style_connexion_visuelle.css">
    <style>
        /* Ajustements spécifiques pour la grille et la langue */
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .input-container select {
            width: 100%;
            padding: 12px 20px;
            background-color: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            font-size: 0.9rem;
            color: #fff;
            outline: none;
            appearance: none;
            -webkit-appearance: none;
            cursor: pointer;
        }
        .input-container select option {
            background: #1f293a;
            color: #fff;
        }
        /* Bouton Retour en haut à gauche */
        .btn-retour {
            position: absolute;
            top: 20px;
            left: 20px;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color 0.3s;
            z-index: 100;
        }
        .btn-retour:hover {
            color: #0ef;
        }
        .right-side .btn-retour {
            color: #718096;
        }
        .right-side .btn-retour:hover {
            color: #0ef;
        }
    </style>
</head>
<body>

    <div class="split-container">
        <div class="left-side">
            <a href="../index.php" class="btn-retour"><i class="fa-solid fa-arrow-left"></i> Retour à l'accueil</a>
            
            <div class="wave-top"></div>
            <div class="illustration-mockup">
                <div class="screen-bg">
                    <i class="fa-solid fa-user-plus screen-icon"></i>
                    <div class="screen-dots">PROFIL ÉLÈVE</div>
                </div>
                <div class="character-shadow"></div>
            </div>
            <div class="wave-bottom"></div>
        </div>

        <div class="right-side">
            <a href="../index.php" class="btn-retour"><i class="fa-solid fa-arrow-left"></i> Retour</a>

            <div class="form-wrapper">
                
                <div class="avatar-circle">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                
                <h2 class="form-title">INSCRIPTION</h2>

                <?php if ($erreur): ?>
                    <div class="error-text"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($erreur); ?></div>
                <?php endif; ?>

                <form action="../../src/Action/traiter_inscription_eleve.php" method="post">
                    
                    <div class="input-container">
                        <input type="text" id="code_etab" name="code_etablissement" placeholder="CODE ÉTABLISSEMENT (Ex: LBY2026)" value="<?php echo htmlspecialchars($inputs['code_etablissement'] ?? ''); ?>" required autocomplete="off">
                        <i class="fa-solid fa-key input-icon"></i>
                    </div>

                    <div class="input-container">
                        <select id="classe_select" name="id_classe" required disabled>
                            <option value="">Saisissez d'abord un code valide...</option>
                        </select>
                        <i class="fa-solid fa-graduation-cap input-icon"></i>
                    </div>

                    <div class="grid-2">
                        <div class="input-container">
                            <input type="text" name="nom" placeholder="NOM" value="<?php echo htmlspecialchars($inputs['nom'] ?? ''); ?>" required>
                        </div>
                        <div class="input-container">
                            <input type="text" name="prenom" placeholder="PRÉNOM" value="<?php echo htmlspecialchars($inputs['prenom'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="input-container">
                            <select name="sexe" required>
                                <option value="" disabled selected>GENRE</option>
                                <option value="F">Féminin</option>
                                <option value="M">Masculin</option>
                            </select>
                            <i class="fa-solid fa-venus-mars input-icon" style="right: 25px;"></i>
                        </div>
                        <div class="input-container">
                            <input type="text" name="ville" placeholder="VILLE" value="<?php echo htmlspecialchars($inputs['ville'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="input-container">
                        <input type="email" name="email" placeholder="ADRESSE EMAIL" value="<?php echo htmlspecialchars($inputs['email'] ?? ''); ?>" required>
                        <i class="fa-regular fa-envelope input-icon"></i>
                    </div>

                    <div class="input-container">
                        <input type="password" name="mot_de_passe" placeholder="MOT DE PASSE" required>
                        <i class="fa-solid fa-lock input-icon"></i>
                    </div>

                    <button type="submit" class="submit-btn">S'INSCRIRE & COMMENCER</button>

                    <div class="form-footer">
                        Déjà inscrit ? <a href="connexion_eleve.php">Se connecter</a>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script>
        document.getElementById('code_etab').addEventListener('input', function() {
            let code = this.value.trim();
            let selectClasse = document.getElementById('classe_select');
            
            if (code.length >= 4) {
                fetch('../../src/Action/recuperer_classes.php?code=' + encodeURIComponent(code))
                    .then(response => response.json())
                    .then(data => {
                        selectClasse.innerHTML = '';
                        if (data.success && data.classes.length > 0) {
                            let defaultOpt = document.createElement('option');
                            defaultOpt.value = "";
                            defaultOpt.textContent = "CHOISISSEZ VOTRE CLASSE";
                            defaultOpt.disabled = true;
                            defaultOpt.selected = true;
                            selectClasse.appendChild(defaultOpt);

                            data.classes.forEach(classe => {
                                let option = document.createElement('option');
                                option.value = classe.id;
                                option.textContent = `${classe.nom} (${classe.niveau})`;
                                selectClasse.appendChild(option);
                            });
                            selectClasse.disabled = false;
                        } else {
                            let option = document.createElement('option');
                            option.value = "";
                            option.textContent = "Code invalide ou aucune classe.";
                            selectClasse.appendChild(option);
                            selectClasse.disabled = true;
                        }
                    })
                    .catch(() => {
                        selectClasse.disabled = true;
                    });
            } else {
                selectClasse.disabled = true;
            }
        });
    </script>
</body>
</html>