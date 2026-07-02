# Guide de Correction - ParcoursAvenir

## 🔧 Corrections appliquées

### 1. ✅ Logo s'affiche maintenant
**Problème**: Le logo n'était pas visible sur la page d'accueil et connexion
**Correction**: 
- Mise à jour du CSS `.pa-logo-mark` pour utiliser `display: inline-flex`
- Le logo s'affichera maintenant correctement

### 2. ✅ Retour à l'accueil depuis connexion
**Problème**: Impossible de revenir à l'accueil depuis la page de connexion sans utiliser les flèches du navigateur
**Correction**: 
- Le logo est maintenant cliquable (lien vers `/index.php`)
- Un bouton "Retour à l'accueil" a été ajouté sous le formulaire de connexion

### 3. ⚠️ Erreur "E-mail ou mot de passe incorrect"
**PROBLÈME PRINCIPAL À RÉSOUDRE**

Cette erreur signifie généralement que:
- ❌ La base de données n'a pas été importée, OU
- ❌ Les utilisateurs démo ne sont pas en base de données, OU
- ❌ Il y a un problème de connexion MySQL

#### 🔍 Comment vérifier le problème

1. **Accédez à la page de diagnostic**:
   - Ouvrez: `http://localhost/Hackathon2026/parcouravenir/public/diag.php`
   - Cette page affichera:
     - ✓/✗ État de connexion MySQL
     - ✓/✗ Nombre d'utilisateurs en base
     - ✓/✗ Liste des utilisateurs disponibles
     - ✓/✗ État des fichiers critiques

#### ✅ Si la base de données est VIDE:

1. **Ouvrir phpMyAdmin**:
   - Allez à: `http://localhost/phpmyadmin`
   - Connectez-vous (utilisateur par défaut: `root`, pas de mot de passe)

2. **Créer/Importer la base de données**:
   - Cliquez sur "Nouvelle" en haut à gauche
   - Entrez: `parcoursavenir`
   - Cliquez "Créer"
   - Allez à l'onglet "Importer"
   - Cliquez "Sélectionner un fichier"
   - Choisissez: `C:\xampp\htdocs\Hackathon2026\parcouravenir\database\parcoursavenir.sql`
   - Cliquez "Exécuter"

3. **Testez la connexion**:
   - Allez à: `http://localhost/Hackathon2026/parcouravenir/public/connexion.php`
   - Entrez les identifiants:
     - Email: `admin@lby.cm`
     - Mot de passe: `demo1234`

#### ✅ Si la base de données contient DES DONNÉES:

Vérifiez les identifiants disponibles via `diag.php`:
- `admin@lby.cm` - Administrateur
- `sandrine@example.com` - Élève
- `parent@example.com` - Parent
- `conseiller@lby.cm` - Conseiller

Tous avec le mot de passe: `demo1234`

---

## 📋 Résumé des fichiers modifiés

| Fichier | Changement |
|---------|-----------|
| `public/connexion.php` | ✅ Logo cliquable + bouton "Retour" ajouté |
| `public/assets/css/style.css` | ✅ CSS du logo amélioré |
| `src/auth.php` | ✅ Gestion d'erreurs améliorée |
| `public/diag.php` | ✅ NOUVEAU - Page de diagnostic |

---

## 🆘 Dépannage supplémentaire

Si le problème persiste après avoir importé la base de données:

1. **Vérifiez que MySQL est actif dans XAMPP**:
   - Ouvrez le Control Panel XAMPP
   - Cliquez "Start" pour le service MySQL

2. **Vérifiez les identifiants MySQL**:
   - Dans `config/app.php` (lignes 41-44):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'parcoursavenir');
   define('DB_USER', 'root');    // Vérifiez cet utilisateur
   define('DB_PASS', '');        // Vérifiez ce mot de passe
   ```

3. **Regardez les erreurs PHP**:
   - Les erreurs PHP s'affichent en haut de la page
   - Vérifiez aussi le fichier log: `C:\xampp\apache\logs\error.log`

---

## 🎯 Prochaines étapes

1. ✅ Testez avec `diag.php`
2. ✅ Importez la base si vide
3. ✅ Essayez de vous connecter
4. ✅ Supprimez `diag.php` avant la production (fichier sensible)

