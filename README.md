# ParcoursAvenir — Site complet (front-end + back-end)

> Plateforme d'orientation scolaire basée sur l'IA pour les élèves camerounais.
> EdTech Day Yaoundé 2026 — Concours A (Hackathon « AI pour l'Éducation »)

---

## 🚀 Installation sous XAMPP (3 étapes)

### Étape 1 — Copier le projet

Copier tout ce dossier dans `C:\xampp\htdocs\` (Windows) ou `/opt/lampp/htdocs/` (Linux/Mac).
Exemple : `C:\xampp\htdocs\parcoursavenir\`

Démarrer **Apache** et **MySQL** dans le panneau XAMPP.

### Étape 2 — Créer la base de données

1. Ouvrir `http://localhost/phpmyadmin`
2. Onglet **Importer**
3. Choisir le fichier `database/parcoursavenir.sql`
4. Cliquer **Exécuter**

Cela crée automatiquement la base `parcoursavenir` avec toutes les tables et les comptes de démonstration.

### Étape 3 — Ouvrir le site

```
http://localhost/parcoursavenir/public/
```

*(Remplacer `parcoursavenir` par le nom exact de ton dossier dans htdocs si différent.)*

---

## 🔑 Comptes de démonstration

Mot de passe identique pour tous : **`demo1234`**

| Rôle | E-mail |
|---|---|
| Administrateur école | `admin@lby.cm` |
| Élève | `sandrine@example.com` |
| Parent | `parent@example.com` |
| Conseiller d'orientation | `conseiller@lby.cm` |

---

## 🤖 Activer l'IA Gemini (optionnel)

Sans clé API, le site fonctionne parfaitement avec des réponses de secours.
Pour activer de vraies réponses générées par l'IA :

1. Aller sur **https://aistudio.google.com/apikey** (gratuit, compte Google)
2. Cliquer **Create API key** → copier la clé
3. Ouvrir `config/app.php`
4. Trouver la ligne :
   ```php
   define('GEMINI_API_KEY', '');  // ← COLLER LA CLÉ ICI
   ```
5. Coller la clé entre les guillemets et enregistrer

---

## 📁 Structure du projet

```
parcoursavenir/
├── config/
│   └── app.php            → Connexion BDD, BASE_URL auto, clé Gemini
├── database/
│   └── parcoursavenir.sql → Script SQL à importer dans phpMyAdmin
├── public/                → Racine web (ouvrir ce dossier dans le navigateur)
│   ├── index.php          → Page d'accueil
│   ├── connexion.php      → Connexion (tous rôles)
│   ├── deconnexion.php    → Déconnexion
│   ├── eleve/             → Espace élève (quiz, résultats, feuille de route)
│   ├── parent/            → Espace parent
│   ├── conseiller/        → Espace conseiller (vue cohorte + détail élève)
│   ├── admin/             → Espace admin (élèves, classes, conseillers)
│   └── assets/            → CSS, JS, images (icônes via CDN Bootstrap)
└── src/
    ├── auth.php           → Authentification et contrôle d'accès par rôle
    ├── ia.php             → Moteur de scoring + appel API Gemini
    └── layout.php         → Navigation, pied de page, fonctions utilitaires
```

---

## 🔒 Sécurité

- Mots de passe hachés avec `password_hash()` (PHP natif, standard de l'industrie)
- Sessions sécurisées (`httponly`, `samesite`)
- Toutes les sorties HTML protégées contre XSS via `e()` = `htmlspecialchars()`
- Toutes les requêtes SQL via PDO préparé (protection contre injections SQL)
- Cloisonnement multi-établissements : chaque requête filtre sur `id_etablissement`
- Contrôle d'accès par rôle sur chaque page (`require_role()`)

---

## 🎨 Technologies utilisées

| Couche | Technologie |
|---|---|
| Back-end | PHP 8.x |
| Base de données | MySQL (via PDO) |
| Intelligence artificielle | API Gemini 2.0 Flash (Google) |
| Front-end | HTML/CSS/JavaScript |
| Framework CSS | Bootstrap 5.3 (CDN) |
| Icônes | Bootstrap Icons (CDN) |
