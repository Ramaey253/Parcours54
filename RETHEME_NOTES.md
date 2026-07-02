# 🎨 RETHEME_NOTES.md — Unification du thème + correction .htaccess

## 1. Thème unifié sur l'identité "Alex"

Les pages d'Alex (about.php, contact.php, connexion_eleve.php,
inscription_ecole.php, etc.) utilisent 5 feuilles CSS différentes, mais
toutes avec la même famille visuelle : **fond bleu marine très sombre,
accent cyan néon, police Poppins, formes très arrondies (pilules)**.

`public/assets/css/style.css` — la feuille de style partagée par **l'accueil,
la connexion, les 4 dashboards (admin/conseiller/parent/élève), le quiz, les
résultats et la feuille de route** — a été entièrement réécrite pour adopter
cette identité, à la place de l'ancien thème violet/or clair.

**Aucune page PHP fonctionnelle modifiée** (juste `src/layout.php` : ajout
d'un lien Google Fonts vers Poppins). Tous les noms de classes CSS existants
(`card-pa`, `btn-violet`, `navbar-pa`, `table-pa`, etc.) sont conservés à
l'identique, seules leurs couleurs/formes/police changent.

### Fichiers d'Alex — non touchés (exactement comme dans parcouravenir.zip)
- `public/about.php`, `public/contact.php`, `public/inscription_ecole.php`
- `public/eleve/connexion_eleve.php`, `inscription_eleve.php`,
  `mot_de_passe_oublie.php`, `reinitialiser_mot_de_passe.php`
- Leurs CSS : `about_contact.css`, `style_connection.css`,
  `style_connexion_eleve_theme.css`, `style_connexion_visuelle.css`,
  `style_inscription_ecole.css`
- Leurs images (`abe.jpeg`, `alex.jpeg`, etc.)

## 2. 🐛 Bug corrigé : "Forbidden" sur inscription école / élève / mot de passe oublié

**Symptôme** : erreur Apache `403 Forbidden` en soumettant le formulaire
"Inscrire une école" (et, sans le savoir encore, ça aurait aussi cassé
"Inscription élève", "Mot de passe oublié", et le chargement AJAX de la
liste des classes).

**Cause** : le `.htaccess` à la racine du projet bloquait tout accès direct
au dossier `src/`, pour empêcher qu'on ouvre `auth.php` ou `ia.php`
directement dans le navigateur (bonne pratique de sécurité). Problème :
cette règle bloquait *aussi* `src/Action/`, qui contient les scripts que
les formulaires du front appellent directement en POST/AJAX :
- `src/Action/traiter_inscription.php` (inscrire une école)
- `src/Action/traiter_inscription_eleve.php` (inscrire un élève)
- `src/Action/traiter_mot_de_passe_oublie.php` (mot de passe oublié)
- `src/Action/recuperer_classes.php` (liste des classes en AJAX)

**Correctif appliqué** dans `.htaccess` (racine) :
```apache
RewriteRule ^(config|database)/ - [F,L]
RewriteRule ^src/(?!Action/) - [F,L]
```
`config/` et `database/` restent totalement bloqués. `src/` reste bloqué
**sauf** `src/Action/`, qui doit rester accessible par design. `auth.php`,
`ia.php`, `layout.php` restent protégés (ils ne sont jamais appelés
directement, seulement inclus via `require` par les pages de `public/`).

## 3. À tester après mise à jour

1. Recharge en forçant le cache (**Ctrl+Maj+R**) pour voir le nouveau thème.
2. Redémarre Apache dans WAMP pour que le nouveau `.htaccess` soit bien pris
   en compte (vérifie que `rewrite_module` est coché dans Apache modules).
3. Reteste dans l'ordre : Inscrire une école → Inscrire un élève (avec
   chargement des classes en AJAX) → Mot de passe oublié.
4. Vérifie visuellement : accueil, connexion, les 4 dashboards, le quiz,
   les résultats (anneau de score), la feuille de route.
