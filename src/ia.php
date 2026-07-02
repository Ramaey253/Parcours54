<?php
// ================================================================
// src/ia.php — Moteur de recommandation : scoring + Gemini
// ================================================================
if (!defined('PA_APP')) die('Accès interdit');

// ----------------------------------------------------------------
// ÉTABLISSEMENTS CAMEROUNAIS PAR DOMAINE
// ----------------------------------------------------------------
function etablissements_referentiel(): array {
    return [
        // ENSEIGNEMENT
        'enseignement' => [
            ['nom' => 'ENS Yaoundé I', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Lettres', 'Sciences', 'Technologie']],
            ['nom' => 'ENS Yaoundé II (Annexe de Bambili)', 'ville' => 'Bambili', 'type' => 'Publique', 'filieres' => ['Lettres', 'Sciences']],
            ['nom' => 'ENERGE Douala', 'ville' => 'Douala', 'type' => 'Publique', 'filieres' => ['Technologie', 'Sciences']],
            ['nom' => 'ENERGE Kumbo', 'ville' => 'Kumbo', 'type' => 'Publique', 'filieres' => ['Lettres', 'Sciences']],
            ['nom' => 'Institut Catholique d\'Afrique Centrale (ICAC)', 'ville' => 'Yaoundé', 'type' => 'Privée', 'filieres' => ['Lettres', 'Sciences', 'Technologie']],
        ],
        // INGÉNIERIE
        'ingenierie' => [
            ['nom' => 'ENSET Douala', 'ville' => 'Douala', 'type' => 'Publique', 'filieres' => ['Génie Mécanique', 'Génie Électrique', 'Génie Civil']],
            ['nom' => 'ENSET Kumba', 'ville' => 'Kumba', 'type' => 'Publique', 'filieres' => ['Génie Civil', 'Technologie']],
            ['nom' => 'POLYTECHNIQUE Yaoundé', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Génie Informatique', 'Génie Mécanique', 'Génie Civil']],
            ['nom' => 'IUT Douala', 'ville' => 'Douala', 'type' => 'Publique', 'filieres' => ['Génie Informatique', 'Génie Mécanique']],
        ],
        // MÉDECINE & SANTÉ
        'medecine' => [
            ['nom' => 'Faculté de Médecine et Sciences Biomédicales (Université de Yaoundé I)', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Médecine', 'Pharmacie', 'Sciences Infirmières']],
            ['nom' => 'Université de Douala - Médecine', 'ville' => 'Douala', 'type' => 'Publique', 'filieres' => ['Médecine', 'Sciences Infirmières']],
            ['nom' => 'Université de Buea - Sciences de la Santé', 'ville' => 'Buea', 'type' => 'Publique', 'filieres' => ['Sciences Infirmières', 'Santé Publique']],
        ],
        // DROIT & POLITIQUE
        'droit' => [
            ['nom' => 'Faculté de Droit (Université de Yaoundé I)', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Droit Privé', 'Droit Public', 'Droit International']],
            ['nom' => 'Faculté de Droit (Université de Douala)', 'ville' => 'Douala', 'type' => 'Publique', 'filieres' => ['Droit', 'Sciences Politiques']],
            ['nom' => 'Université Catholique d\'Afrique Centrale - Droit', 'ville' => 'Yaoundé', 'type' => 'Privée', 'filieres' => ['Droit', 'Administration Publique']],
        ],
        // ÉCONOMIE & GESTION
        'economie' => [
            ['nom' => 'Faculté d\'Économie et de Gestion (Université de Yaoundé II)', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Économie', 'Gestion', 'Comptabilité']],
            ['nom' => 'ESSEC Cameroon', 'ville' => 'Yaoundé', 'type' => 'Privée', 'filieres' => ['MBA', 'Management', 'Finance']],
            ['nom' => 'ISEAG (Institut Supérieur d\'Études Agro-Commerciales)', 'ville' => 'Yaoundé', 'type' => 'Privée', 'filieres' => ['Gestion Agricole', 'Économie Agricole']],
        ],
        'sciences_humaines' => [
            ['nom' => 'Faculté des Lettres et Sciences Humaines (Université de Yaoundé I)', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Journalisme', 'Communication', 'Sociologie']],
            ['nom' => 'Université de Douala - Faculté des Arts et Lettres', 'ville' => 'Douala', 'type' => 'Publique', 'filieres' => ['Littérature', 'Communication', 'Relations Internationales']],
        ],
        'sciences_appliquees' => [
            ['nom' => 'IUT Douala', 'ville' => 'Douala', 'type' => 'Publique', 'filieres' => ['Agronomie', 'Environnement', 'Logistique']],
            ['nom' => 'ENAM (École Nationale d\'Agriculture de Meknès)', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Agronomie', 'Environnement']],
        ],
        'securite' => [
            ['nom' => 'École Nationale de Police', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Sécurité Publique', 'Police', 'Gendarmerie']],
            ['nom' => 'École Nationale de la Défense Civile', 'ville' => 'Yaoundé', 'type' => 'Publique', 'filieres' => ['Sécurité Civile', 'Prévention et Secours']],
        ],
    ];
}

// ----------------------------------------------------------------
// RÉFÉRENTIEL DES FILIÈRES ET CRITÈRES DE SCORING
// ----------------------------------------------------------------
function filieres_referentiel(): array {
    return [
        // ENSEIGNEMENT
        ['nom' => 'Enseignement Primaire', 'domaine' => 'Enseignement', 'niveau' => '3e', 'matieres_cles' => ['litterature', 'langues'], 'logique_requise' => 'moyen'],
        ['nom' => 'Enseignement Secondaire (Lettres)', 'domaine' => 'Enseignement', 'niveau' => 'terminale', 'matieres_cles' => ['litterature', 'philosophie'], 'logique_requise' => 'moyen'],
        ['nom' => 'Enseignement Secondaire (Sciences)', 'domaine' => 'Enseignement', 'niveau' => 'terminale', 'matieres_cles' => ['mathematiques', 'sciences'], 'logique_requise' => 'fort'],
        
        // INGÉNIERIE
        ['nom' => 'Génie Informatique', 'domaine' => 'Ingénierie', 'niveau' => 'terminale', 'matieres_cles' => ['mathematiques', 'sciences'], 'logique_requise' => 'fort'],
        ['nom' => 'Génie Mécanique', 'domaine' => 'Ingénierie', 'niveau' => 'terminale', 'matieres_cles' => ['mathematiques', 'sciences', 'technique'], 'logique_requise' => 'fort'],
        ['nom' => 'Génie Civil', 'domaine' => 'Ingénierie', 'niveau' => 'terminale', 'matieres_cles' => ['mathematiques', 'sciences', 'technique'], 'logique_requise' => 'fort'],
        
        // MÉDECINE
        ['nom' => 'Médecine', 'domaine' => 'Médecine & Santé', 'niveau' => 'terminale', 'matieres_cles' => ['sciences', 'mathematiques'], 'logique_requise' => 'fort'],
        ['nom' => 'Pharmacie', 'domaine' => 'Médecine & Santé', 'niveau' => 'terminale', 'matieres_cles' => ['sciences', 'mathematiques'], 'logique_requise' => 'fort'],
        ['nom' => 'Sciences Infirmières', 'domaine' => 'Médecine & Santé', 'niveau' => 'lycee', 'matieres_cles' => ['sciences'], 'logique_requise' => 'moyen'],
        
        // DROIT
        ['nom' => 'Droit', 'domaine' => 'Droit & Politique', 'niveau' => 'terminale', 'matieres_cles' => ['litterature', 'philosophie'], 'logique_requise' => 'moyen'],
        ['nom' => 'Sciences Politiques', 'domaine' => 'Droit & Politique', 'niveau' => 'terminale', 'matieres_cles' => ['litterature', 'histoire'], 'logique_requise' => 'moyen'],
        
        // ÉCONOMIE
        ['nom' => 'Économie & Gestion', 'domaine' => 'Économie & Gestion', 'niveau' => 'terminale', 'matieres_cles' => ['mathematiques', 'litterature'], 'logique_requise' => 'moyen'],
        ['nom' => 'Comptabilité', 'domaine' => 'Économie & Gestion', 'niveau' => 'terminale', 'matieres_cles' => ['mathematiques'], 'logique_requise' => 'moyen'],
        ['nom' => 'Agronomie / Environnement', 'domaine' => 'Sciences Appliquées', 'niveau' => 'terminale', 'matieres_cles' => ['sciences', 'technique'], 'logique_requise' => 'moyen'],
        ['nom' => 'Sécurité Publique & Défense Civile', 'domaine' => 'Sécurité & Défense', 'niveau' => 'lycee', 'matieres_cles' => ['sciences', 'technique'], 'logique_requise' => 'moyen'],
        
        // SCIENCES HUMAINES
        ['nom' => 'Journalisme & Communication', 'domaine' => 'Sciences Humaines', 'niveau' => 'terminale', 'matieres_cles' => ['litterature', 'langues'], 'logique_requise' => 'moyen'],
        ['nom' => 'Lettres Classiques', 'domaine' => 'Sciences Humaines', 'niveau' => 'terminale', 'matieres_cles' => ['litterature', 'langues'], 'logique_requise' => 'faible'],
        ['nom' => 'Histoire & Géographie', 'domaine' => 'Sciences Humaines', 'niveau' => 'terminale', 'matieres_cles' => ['histoire', 'litterature'], 'logique_requise' => 'moyen'],
    ];
}

// ----------------------------------------------------------------
// SÉRIES RECOMMANDÉES POUR CLASSES INFÉRIEURES (3e, 2nde)
// ----------------------------------------------------------------
function series_par_domaine(): array {
    return [
        'enseignement' => ['A', 'D', 'E'],
        'ingenierie' => ['C', 'D', 'E'],
        'medecine' => ['C', 'D'],
        'droit' => ['A', 'B'],
        'economie' => ['A', 'G'],
        'sciences' => ['C', 'D', 'E'],
        'sciences_humaines' => ['A', 'B'],
        'sciences_appliquees' => ['C', 'D', 'E'],
        'securite' => ['D', 'E'],
    ];
}

function normaliser_texte(string $texte): string {
    $texte = mb_strtolower($texte, 'UTF-8');
    $texte = str_replace(
        ['é','è','ê','ë','à','â','ä','î','ï','ô','ö','ù','û','ü','ç','œ','æ'],
        ['e','e','e','e','a','a','a','i','i','o','o','u','u','u','c','oe','ae'],
        $texte
    );
    $texte = preg_replace('/[^a-z0-9\s]+/u', ' ', $texte);
    return trim(preg_replace('/\s+/', ' ', $texte));
}

function charger_base_professions(): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = ['domaines' => []];
    $sources = [
        __DIR__ . '/../database/profession_db_part1.json',
        __DIR__ . '/../database/profession_db_part2.json',
        __DIR__ . '/../database/profession_db_techniques.json',
    ];

    foreach ($sources as $source) {
        if (!file_exists($source)) {
            continue;
        }
        $json = json_decode(file_get_contents($source), true);
        if (!is_array($json)) {
            continue;
        }
        if (!empty($json['domaines']) && is_array($json['domaines'])) {
            $cache['domaines'] = array_merge($cache['domaines'], $json['domaines']);
        }
        if (!empty($json['domaines_suite']) && is_array($json['domaines_suite'])) {
            $cache['domaines'] = array_merge($cache['domaines'], $json['domaines_suite']);
        }
        if (!empty($json['domaines_techniques']) && is_array($json['domaines_techniques'])) {
            $cache['domaines'] = array_merge($cache['domaines'], $json['domaines_techniques']);
        }
    }
    return $cache;
}

function obtenir_professions(): array {
    static $professions = null;
    if ($professions !== null) {
        return $professions;
    }
    $professions = [];
    foreach (charger_base_professions()['domaines'] as $domaine) {
        $nomDomaine = $domaine['nom'] ?? '';
        foreach ($domaine['professions'] ?? [] as $profession) {
            $profession['domaine'] = $nomDomaine;
            $professions[] = $profession;
        }
    }
    return $professions;
}

function chercher_profession_par_texte(string $texte): ?array {
    $texte_norm = normaliser_texte($texte);
    if ($texte_norm === '') {
        return null;
    }

    $meilleur = null;
    $meilleurScore = 0;
    foreach (obtenir_professions() as $profession) {
        $nom_norm = normaliser_texte($profession['nom'] ?? '');
        $desc_norm = normaliser_texte($profession['description'] ?? '');
        $domaine_norm = normaliser_texte($profession['domaine'] ?? '');

        $score = 0;
        if ($nom_norm === $texte_norm) {
            $score += 120;
        }
        if ($nom_norm !== '' && str_contains($nom_norm, $texte_norm)) {
            $score += 90;
        }
        if ($desc_norm !== '' && str_contains($desc_norm, $texte_norm)) {
            $score += 70;
        }
        if ($domaine_norm !== '' && str_contains($domaine_norm, $texte_norm)) {
            $score += 50;
        }

        similar_text($texte_norm, $nom_norm, $percent);
        $score = max($score, (int)$percent);

        if ($score > $meilleurScore) {
            $meilleurScore = $score;
            $meilleur = $profession;
        }
    }

    if ($meilleurScore >= 50) {
        return $meilleur;
    }

    $domainKey = extraire_domaine_ambition($texte);
    if ($domainKey) {
        foreach (obtenir_professions() as $profession) {
            if (str_contains(normaliser_texte($profession['domaine'] ?? ''), normaliser_texte(str_replace('_', ' ', $domainKey)))) {
                return $profession;
            }
        }
    }

    return $meilleur;
}

function trouver_profession_par_nom(string $nom): ?array {
    $nom_norm = normaliser_texte($nom);
    if ($nom_norm === '') {
        return null;
    }
    foreach (obtenir_professions() as $profession) {
        if (normaliser_texte($profession['nom'] ?? '') === $nom_norm) {
            return $profession;
        }
    }
    return null;
}

function recommander_profession(array $reponses): array {
    $ambition = trim($reponses['ambitions'] ?? '');
    $profession = null;

    if ($ambition !== '') {
        $profession = chercher_profession_par_texte($ambition);
    }

    if (!$profession && !empty($reponses['matieres_preferees'])) {
        $matieres = is_array($reponses['matieres_preferees']) ? $reponses['matieres_preferees'] : explode(',', $reponses['matieres_preferees']);
        if (in_array('mathematiques', $matieres, true) && in_array('sciences', $matieres, true)) {
            $profession = chercher_profession_par_texte('ingénieur');
        } elseif (in_array('litterature', $matieres, true) || in_array('langues', $matieres, true)) {
            $profession = chercher_profession_par_texte('enseignant');
        } elseif (in_array('technique', $matieres, true)) {
            if (in_array('mathematiques', $matieres, true) || in_array('sciences', $matieres, true)) {
                $profession = trouver_profession_par_nom('Technicien en Génie Civil / BTP (Série F4)');
            } elseif (in_array('litterature', $matieres, true) || in_array('langues', $matieres, true)) {
                $profession = trouver_profession_par_nom('Technicien en Techniques Commerciales (Série G3)');
            } else {
                $profession = trouver_profession_par_nom('Technicien en Construction Mécanique (Série F1)');
            }
        }
    }

    if (!$profession && $ambition !== '') {
        $profession = chercher_profession_par_texte($ambition);
    }

    if (!$profession) {
        $profession = trouver_profession_par_nom('Enseignant Primaire') ?? ['nom' => 'Orientation générale', 'description' => 'Un parcours adapté à ton profil et à ton ambition.', 'niveau_entree' => '', 'duree_formation' => '', 'diplome' => '', 'opportunites' => [], 'debouches_cameroun' => '', 'etablissements_cameroun' => [], 'etablissements_etranger' => [], 'domaine' => 'Orientation générale'];
    }

    return $profession;
}

// ----------------------------------------------------------------
// SÉRIE UNIQUE RECOMMANDÉE (pas une liste)
// ----------------------------------------------------------------
function recommander_series_pour_profession(array $reponses, array $profession): string {
    if (!empty($profession['serie'])) {
        return $profession['serie'];
    }

    $domaine = normaliser_texte($profession['domaine'] ?? '');
    $series_possibles = [];

    foreach (series_par_domaine() as $key => $liste) {
        if ($domaine !== '' && str_contains($domaine, $key)) {
            $series_possibles = $liste;
            break;
        }
    }

    if (empty($series_possibles)) {
        $matieres = is_array($reponses['matieres_preferees'] ?? '')
            ? $reponses['matieres_preferees']
            : explode(',', $reponses['matieres_preferees'] ?? '');
        if (in_array('mathematiques', $matieres, true) || in_array('sciences', $matieres, true)) {
            $series_possibles = ['C', 'D', 'E'];
        } elseif (in_array('litterature', $matieres, true) || in_array('langues', $matieres, true)) {
            $series_possibles = ['A', 'B'];
        } else {
            $series_possibles = ['A', 'C', 'D', 'G'];
        }
    }

    if (count($series_possibles) === 1) {
        return $series_possibles[0];
    }

    $matieres = is_array($reponses['matieres_preferees'] ?? '')
        ? $reponses['matieres_preferees']
        : explode(',', $reponses['matieres_preferees'] ?? '');

    if (in_array('C', $series_possibles, true) && in_array('D', $series_possibles, true)) {
        if (str_contains($domaine, 'medecine') || str_contains($domaine, 'sante')) {
            return 'D';
        }
        if (str_contains($domaine, 'ingenierie') || str_contains($domaine, 'technologie')) {
            return 'C';
        }
        if (in_array('mathematiques', $matieres, true) && !in_array('sciences', $matieres, true)) {
            return 'C';
        }
        return 'D';
    }

    return $series_possibles[0];
}

function matiere_cle_principale(array $profession): string {
    $libelles = [
        'mathematiques' => 'mathématiques',
        'sciences'      => 'sciences (physique/SVT)',
        'langues'       => 'langues',
        'litterature'   => 'littérature/histoire',
        'technique'     => 'matières techniques',
    ];
    $cles = $profession['matieres_cles'] ?? [];
    if (!empty($cles) && isset($libelles[$cles[0]])) {
        return $libelles[$cles[0]];
    }
    return 'la matière liée à ton domaine';
}

function construire_reponses_ia(array $reponses, array $profession, string $serie): array {
    $matieres = is_array($reponses['matieres_preferees']) ? implode(', ', $reponses['matieres_preferees']) : ($reponses['matieres_preferees'] ?? '');
    $ambition = trim($reponses['ambitions'] ?? '');
    $ville = trim($reponses['ville'] ?? 'Yaoundé');
    $opportunites = $profession['opportunites'] ?? [];
    if (is_array($opportunites)) {
        $opportunites = implode(', ', $opportunites);
    }

    $q1 = $ambition !== ''
        ? "Ta meilleure direction actuelle est le métier de {$profession['nom']}, en cohérence avec ton ambition de '$ambition'."
        : "Ta réponse montre que tu dois d'abord te concentrer sur une série adaptée comme $serie afin de garder le maximum d'options ouvertes.";

    $matiere_cle_principale = matiere_cle_principale($profession);
    $moyenne_cle = $reponses['moyenne_matiere_cle'] ?? null;

    $q2 = "Tes matières préférées sont $matieres. Cela montre que ton profil est bien aligné avec le domaine de {$profession['domaine']}. ";
    if ($moyenne_cle !== null && $moyenne_cle < 12) {
        $q2 .= "Ta moyenne actuelle en $matiere_cle_principale (environ {$moyenne_cle}/20) montre qu'il y a une belle marge de progression : "
             . "rien d'inquiétant, beaucoup d'élèves progressent vite dès qu'ils se concentrent sur cette matière en lien avec leur objectif.";
    } elseif ($moyenne_cle !== null) {
        $q2 .= "Ta moyenne actuelle en $matiere_cle_principale (environ {$moyenne_cle}/20) est un bon point d'appui pour la suite.";
    } else {
        $q2 .= "Continue à renforcer tes matières clés au fil du temps, surtout celles liées à ton objectif.";
    }

    $q3 = "Commence par te renseigner dans des établissements camerounais qui forment au métier de {$profession['nom']} et dans ta région ($ville).";
    $a_etab_cameroun = !empty($profession['etablissements_cameroun']['publics']) || !empty($profession['etablissements_cameroun']['prives']);
    if ($a_etab_cameroun) {
        $premiers = [];
        foreach (['publics','prives'] as $type) {
            foreach ($profession['etablissements_cameroun'][$type] ?? [] as $etab) {
                if (count($premiers) === 3) break 2;
                $premiers[] = $etab['nom'] . ' (' . ($etab['ville'] ?? 'Cameroun') . ')';
            }
        }
        if ($premiers) {
            $q3 .= ' Par exemple : ' . implode(' ; ', $premiers) . '.';
        }
    } else {
        // BUGFIX : certains métiers (ex: Pilote de Ligne Aérienne) n'ont
        // aucun établissement camerounais listé. Avant cette correction,
        // le conseil restait vague ("renseigne-toi") sans jamais mentionner
        // les écoles étrangères pourtant déjà présentes dans nos données,
        // ni la note explicative associée (ex: formation théorique possible
        // au Cameroun, pratique uniquement à l'étranger).
        $note = $profession['etablissements_cameroun']['note'] ?? '';
        $etranger = array_slice($profession['etablissements_etranger'] ?? [], 0, 4);
        $noms_etranger = array_map(fn($e) => $e['nom'] . ' (' . ($e['pays'] ?? '') . ')', $etranger);

        $q3 = $note !== '' ? $note : "Il n'existe pas encore d'établissement camerounais dédié à {$profession['nom']}.";
        if (!empty($noms_etranger)) {
            $q3 .= ' Des écoles reconnues à l\'étranger forment à ce métier : ' . implode(' ; ', $noms_etranger) . '.';
        }
    }

    $q4 = "Commence par choisir ta série et préparer ton dossier d'orientation. Rapproche-toi de ton conseiller, améliore tes notes dans les matières clés et participe à des activités liées au domaine.";
    $q5 = "Les débouchés pour {$profession['nom']} incluent : $opportunites.";
    $q6 = "La formation dure généralement {$profession['duree_formation']} et conduit au diplôme {$profession['diplome']}.";
    $q7 = "Si tu apprécies $matieres et si tu es motivé par {$profession['domaine']}, ce parcours peut te convenir. Parle-en à un conseiller pour confirmer ton intérêt.";

    if ($ambition === '') {
        $q1 = "Tu n'as pas encore défini une ambition précise. La priorité est de choisir une série adaptée ($serie) et de découvrir le métier de {$profession['nom']}.";
    }

    return [
        'q1' => $q1,
        'q2' => $q2,
        'q3' => $q3,
        'q4' => $q4,
        'q5' => $q5,
        'q6' => $q6,
        'q7' => $q7,
    ];
}

function formater_etablissements_profession(array $profession): array {
    $liste = [];
    foreach (['publics', 'prives'] as $type) {
        foreach ($profession['etablissements_cameroun'][$type] ?? [] as $etab) {
            $liste[] = [
                'nom' => $etab['nom'] ?? '',
                'ville' => $etab['ville'] ?? '',
                'type' => $type === 'publics' ? 'Publique' : 'Privée',
                'filieres' => $profession['nom'] ? [$profession['nom']] : [],
            ];
        }
    }
    return $liste;
}

// ----------------------------------------------------------------
// NOUVELLE VERSION DE construire_roadmap : personnalisée et concrète
// ----------------------------------------------------------------
function construire_roadmap(array $reponses, array $profession, string $serie): array {
    $niveau = $reponses['niveau_scolaire'] ?? '';
    $ville  = trim($reponses['ville'] ?? 'Yaoundé');
    $budget = $reponses['budget_familial'] ?? 'non_renseigne';

    // Établissements post-bac de la profession (pour les lycéens / bacheliers)
    $etabs = $profession['etablissements_cameroun'] ?? [];
    $etabs_publics  = $etabs['publics'] ?? [];
    $etabs_prives   = $etabs['prives'] ?? [];
    $tous_etabs = array_merge($etabs_publics, $etabs_prives);
    $noms_etabs = array_slice(array_map(fn($e) => $e['nom'] . ' (' . ($e['ville'] ?? 'Cameroun') . ')', $tous_etabs), 0, 3);
    $liste_etabs = !empty($noms_etabs) ? implode(' ; ', $noms_etabs) : 'les établissements proposant cette formation';

    $serieTexte = $serie !== '' ? "Série recommandée : $serie." : '';

    // Cas 3e : on ne construira pas cette roadmap ici (elle est gérée dans generer_contenu_ia pour le type orientation_3e)
    // mais pour les autres niveaux, on produit un roadmap personnalisé.
    if ($niveau === '3e') {
        // Ce cas ne devrait pas arriver car on utilise la roadmap spécifique 3e,
        // mais on garde une version générique de secours.
        return [
            'court' => [
                "Choisis la voie qui correspond le mieux à ton profil (générale ou technique).",
                "Renseigne-toi sur les lycées proches de chez toi ($ville) qui proposent les séries adaptées.",
                "Prépare ton dossier d'inscription en 2nde pour la rentrée prochaine."
            ],
            'moyen' => [
                "Suis les conseils de ton professeur principal et de ton conseiller d'orientation.",
                "Participe aux journées portes ouvertes des établissements.",
                "Renforce tes compétences dans les matières clés de la voie choisie."
            ],
            'long' => [
                "Obtiens ton bac dans la série choisie.",
                "Prépare les concours ou les dossiers d'entrée dans les écoles supérieures."
            ]
        ];
    }

    // Cas lycée (2nde, 1ère, Terminale)
    if ($niveau === 'lycee') {
        return [
            'court' => [
                "Confirme ton orientation vers le métier de {$profession['nom']} en rencontrant un professionnel du secteur.",
                "Choisis définitivement ta série : $serieTexte",
                "Identifie les établissements post-bac qui forment à ce métier : $liste_etabs."
            ],
            'moyen' => [
                "Prépare ton dossier pour les concours ou les candidatures (notes, lettre de motivation, projet professionnel).",
                "Participe à des stages ou des ateliers en lien avec le domaine {$profession['domaine']}.",
                "Visite les établissements ciblés et échange avec les étudiants ou les enseignants."
            ],
            'long' => [
                "Obtiens ton bac avec les spécialités requises.",
                "Postule dans les établissements sélectionnés (concours ou admission sur dossier).",
                "Construis ton réseau et cherche un premier stage pour valider ton choix."
            ]
        ];
    }

    // Cas bachelier (ou autre)
    return [
        'court' => [
            "Dépose dès maintenant ta candidature dans les établissements qui forment au métier de {$profession['nom']} : $liste_etabs.",
            "Prépare les concours d'entrée si nécessaire (révisions, annales, entraînements).",
            "Renseigne-toi sur les aides financières (bourses, prêts) disponibles au Cameroun."
        ],
        'moyen' => [
            "Finalise ton dossier d'inscription et envoie-le avant les dates limites.",
            "Si tu es admis, prépare ta rentrée : logement, fournitures, emploi du temps.",
            "Si tu es sur liste d'attente, prépare un plan B (autre établissement ou année de césure)."
        ],
        'long' => [
            "Suis la formation avec assiduité et cherche des stages en entreprise dès la première année.",
            "Participe aux réseaux professionnels et aux événements de ton secteur.",
            "Prépare ton insertion professionnelle ou une poursuite d'études spécialisées."
        ]
    ];
}

// ----------------------------------------------------------------
// CALCUL DU SCORE (0→100)
// ----------------------------------------------------------------
function calculer_score(array $reponses, array $filiere): int {
    $score = 0;
    $niveaux = ['faible' => 0, 'moyen' => 1, 'fort' => 2];

    $matieres = $reponses['matieres_preferees'] ?? [];
    if (is_string($matieres)) {
        $matieres = explode(',', $matieres);
    }
    foreach ($filiere['matieres_cles'] as $mc) {
        if (in_array($mc, $matieres, true)) {
            $score += 27;
        }
    }
    $score = min($score, 80);

    $logique_eleve  = $reponses['competence_logique'] ?? 'moyen';
    $logique_requise = $filiere['logique_requise'];
    $ecart = abs(($niveaux[$logique_eleve] ?? 1) - ($niveaux[$logique_requise] ?? 1));
    if ($ecart === 0)      $score += 20;
    elseif ($ecart === 1)  $score += 10;

    return max(0, min(100, $score));
}

// ----------------------------------------------------------------
// DÉTERMINE LA MEILLEURE FILIÈRE
// ----------------------------------------------------------------
function meilleure_filiere(array $reponses): array {
    $domaine_ambition = extraire_domaine_ambition($reponses['ambitions'] ?? '');
    $domaine_cible = $domaine_ambition ? normaliser_domaine(str_replace('_', ' ', $domaine_ambition)) : '';
    $best      = null;
    $bestScore = -1;
    
    foreach (filieres_referentiel() as $f) {
        $s = calculer_score($reponses, $f);
        if ($domaine_cible && str_contains(normaliser_domaine($f['domaine']), $domaine_cible)) {
            $s += 30;
        }
        if ($s > $bestScore) {
            $bestScore = $s;
            $best      = $f;
        }
    }
    return ['filiere' => $best, 'score' => max(0, min(100, $bestScore))];
}

// ----------------------------------------------------------------
// SYNTHÈSE DE COHORTE POUR LE CONSEILLER (vue agrégée par classe)
// ----------------------------------------------------------------
// Plutôt que de laisser le conseiller éplucher élève par élève, on
// produit une phrase de synthèse en langage naturel à partir des
// statistiques de la classe : qui a répondu, vers quoi la classe
// s'oriente majoritairement, et qui a besoin d'un accompagnement
// renforcé (score de confiance faible).
function synthese_cohorte(array $eleves): string {
    $total = count($eleves);
    if ($total === 0) {
        return "Cette classe ne compte encore aucun élève enregistré.";
    }

    $quiz_fait = 0;
    $par_filiere = [];
    $confiance_faible = [];
    foreach ($eleves as $el) {
        if (!empty($el['filiere'])) {
            $quiz_fait++;
            $par_filiere[$el['filiere']] = ($par_filiere[$el['filiere']] ?? 0) + 1;
            if (($el['confiance'] ?? '') === 'faible') {
                $confiance_faible[] = trim(($el['prenom'] ?? '') . ' ' . ($el['nom'] ?? ''));
            }
        }
    }
    $en_attente = $total - $quiz_fait;

    if ($quiz_fait === 0) {
        return "Aucun élève de cette classe n'a encore complété le quiz d'orientation. Encourage-les à le faire pour obtenir une première synthèse.";
    }

    arsort($par_filiere);
    $top_filiere = array_key_first($par_filiere);
    $top_nb = $par_filiere[$top_filiere];

    $phrase = "Sur les $total élève" . ($total > 1 ? 's' : '') . " de cette classe, $quiz_fait ont complété le quiz"
        . ($en_attente > 0 ? " ($en_attente en attente)." : ".");

    $phrase .= " La filière la plus représentée est \"$top_filiere\""
        . " ($top_nb élève" . ($top_nb > 1 ? 's' : '') . ").";

    if (count($par_filiere) > 1) {
        $phrase .= " La classe reste diversifiée avec " . count($par_filiere) . " filières différentes au total.";
    }

    $nb_faible = count($confiance_faible);
    if ($nb_faible > 0) {
        $phrase .= " $nb_faible profil" . ($nb_faible > 1 ? 's ont' : ' a') . " un score de confiance faible et pourrai"
            . ($nb_faible > 1 ? 'ent' : 't') . " bénéficier d'un accompagnement renforcé"
            . ($nb_faible <= 3 ? " (" . implode(', ', $confiance_faible) . ")" : "") . "."
            . " C'est un bon point de départ pour tes prochains entretiens individuels.";
    } else {
        $phrase .= " Aucun profil ne présente de score de confiance faible pour le moment.";
    }

    return $phrase;
}

// ----------------------------------------------------------------
// PLUSIEURS PISTES RÉALISABLES (lycée / bachelier)
// ----------------------------------------------------------------
// Objectif : quand l'élève n'a pas d'ambition claire (ou même juste pour
// lui laisser le choix), on ne l'enferme pas dans UNE SEULE recommandation.
// On calcule un score pour chaque filière du référentiel (comme pour la
// recommandation principale) et on retient les meilleures pistes suivantes,
// à condition qu'elles soient réellement compatibles avec son profil
// (score suffisant) — donc réalisables, pas juste une liste au hasard.
function alternatives_realisables(array $reponses, array $profession_principale, int $limite = 3): array {
    $domaine_ambition = extraire_domaine_ambition($reponses['ambitions'] ?? '');
    $domaine_cible = $domaine_ambition ? normaliser_domaine(str_replace('_', ' ', $domaine_ambition)) : '';
    $nom_principal_norm = normaliser_texte($profession_principale['nom'] ?? '');

    $candidats = [];
    foreach (filieres_referentiel() as $f) {
        if (normaliser_texte($f['nom']) === $nom_principal_norm) {
            continue; // on ne répète pas la recommandation déjà mise en avant
        }
        $s = calculer_score($reponses, $f);
        if ($domaine_cible && str_contains(normaliser_domaine($f['domaine']), $domaine_cible)) {
            $s += 30;
        }
        $candidats[] = ['filiere' => $f, 'score' => max(0, min(100, $s))];
    }

    usort($candidats, fn($a, $b) => $b['score'] <=> $a['score']);

    $resultat = [];
    $seuil_realisable = 35; // en dessous, la piste n'a pas assez de points communs avec le profil
    foreach ($candidats as $c) {
        if (count($resultat) >= $limite) {
            break;
        }
        if ($c['score'] < $seuil_realisable) {
            continue;
        }

        $filiere = $c['filiere'];
        $profession = trouver_profession_par_nom($filiere['nom']) ?? $filiere;
        $serie = recommander_series_pour_profession($reponses, $profession);
        $etabs = formater_etablissements_profession($profession);
        if (empty($etabs)) {
            $cle_domaine = extraire_domaine_ambition($filiere['domaine']) ?? '';
            $etabs = etablissements_referentiel()[$cle_domaine] ?? [];
        }

        $resultat[] = [
            'nom'                => $filiere['nom'],
            'domaine'            => $filiere['domaine'],
            'score'              => $c['score'],
            'description'        => $profession['description']
                ?? "Une piste compatible avec ton profil, à approfondir avec ton conseiller d'orientation.",
            'serie_recommandee'  => $serie,
            'etablissements'     => array_slice($etabs, 0, 2),
        ];
    }
    return $resultat;
}

// ----------------------------------------------------------------
// REFORMULATION POUR LE PARENT : coût, durée, débouchés concrets
// ----------------------------------------------------------------
// Le parent ne lit pas le même langage que l'élève : il veut savoir si
// c'est finançable, combien de temps ça dure, et ce que ça donne comme
// travail au bout. On construit un message dédié à partir des données
// de la profession, plutôt que de réafficher les réponses de l'élève.
function generer_message_parent(array $reponses, array $profession): array {
    $budget = $reponses['budget_familial'] ?? 'non_renseigne';
    $duree  = $profession['duree_formation'] ?? null;
    $diplome = $profession['diplome'] ?? null;
    $salaire = $profession['salaire_cameroun_fcfa'] ?? null;
    $debouches_txt = $profession['debouches_cameroun'] ?? null;
    $opportunites = $profession['opportunites'] ?? [];

    $etabs = formater_etablissements_profession($profession);
    $a_public = false;
    $a_prive = false;
    foreach ($etabs as $e) {
        if (($e['type'] ?? '') === 'Publique') $a_public = true;
        if (($e['type'] ?? '') === 'Privée')   $a_prive = true;
    }

    // --- Coût / accessibilité ---
    if ($budget === 'faible') {
        $cout = $a_public
            ? "Cette orientation reste accessible même avec un budget familial modeste : plusieurs établissements publics proposent cette formation, avec des frais de scolarité nettement plus bas que le privé. Renseignez-vous aussi sur les bourses d'État."
            : "Cette orientation demande un effort financier plus important. Avant de vous engager, renseignez-vous sur les bourses, les prêts étudiants et les éventuelles aides de l'établissement.";
    } elseif ($budget === 'moyen') {
        $cout = "Avec un budget familial moyen, cette orientation est réaliste, en particulier si vous combinez établissements publics et privés selon les places disponibles au moment de l'inscription.";
    } elseif ($budget === 'eleve') {
        $cout = "Le budget ne devrait pas être un frein pour cette orientation : vous pouvez envisager aussi bien les établissements publics que privés, selon la qualité de formation recherchée.";
    } else {
        $cout = "Nous n'avons pas d'indication précise sur votre budget. Nous vous conseillons de comparer les frais des établissements publics et privés proposant cette formation avant de faire un choix définitif."
            . ($a_public ? " Bonne nouvelle : des établissements publics existent pour cette filière, ce qui laisse une option plus abordable." : "");
    }

    // --- Durée des études ---
    if ($duree) {
        $duree_txt = "Cette formation dure environ $duree" . ($diplome ? ", pour obtenir le diplôme de $diplome." : ".");
    } else {
        $duree_txt = "La durée exacte dépend de l'établissement choisi ; le conseiller d'orientation pourra vous donner une estimation précise.";
    }

    // --- Débouchés concrets ---
    $morceaux = [];
    if ($debouches_txt) $morceaux[] = $debouches_txt;
    if (!empty($opportunites)) $morceaux[] = "Débouchés principaux : " . implode(', ', array_slice((array)$opportunites, 0, 4)) . ".";
    if ($salaire) $morceaux[] = "Salaire indicatif au Cameroun : $salaire FCFA/mois.";
    $debouches = !empty($morceaux)
        ? implode(' ', $morceaux)
        : "Les débouchés précis dépendent de la spécialisation choisie ; votre enfant pourra en discuter avec son conseiller d'orientation.";

    // --- Désamorçage : "et si je pense autrement pour mon enfant ?" ---
    // La recherche académique sur l'orientation au Cameroun montre que le
    // choix de filière se fait souvent par mimétisme ou par pression
    // familiale, sans tenir compte des aptitudes réelles de l'élève. On
    // adresse ce point directement, sans juger le parent, en s'appuyant
    // sur la filière recommandée et le rêve exprimé par l'enfant.
    $filiere_nom = $profession['nom'] ?? 'cette orientation';
    $ambition_enfant = trim($reponses['ambitions'] ?? '');

    $conflit = "Il est tout à fait normal d'avoir une idée précise de l'avenir de votre enfant — c'est le signe que vous vous investissez dans sa réussite. "
        . "Si votre souhait est différent de la recommandation ($filiere_nom), gardez en tête qu'elle se base sur les résultats scolaires, les centres d'intérêt et les aptitudes réellement observés chez votre enfant, et non sur une préférence générale. "
        . "Cela ne ferme aucune porte : rien n'empêche d'explorer les deux pistes en parallèle, ou de revoir la situation dans quelques mois si les résultats scolaires évoluent. "
        . "Ce qui compte le plus, à ce stade, est que votre enfant garde confiance et se sente soutenu dans son cheminement — un projet imposé sans adhésion réelle a beaucoup moins de chances d'aboutir qu'un projet compris et accepté.";

    if ($ambition_enfant !== '') {
        $conflit .= " À noter : votre enfant a lui-même exprimé le souhait de \"$ambition_enfant\" — ça vaut la peine d'en discuter ensemble avant de trancher, pour comprendre ce qui motive ce choix de son côté.";
    }

    // --- Mini-guide pédagogique : accompagner sans imposer ---
    $guide = [
        "Demandez à votre enfant pourquoi il/elle est attiré(e) par ce domaine, avant de donner votre avis — comprendre sa motivation aide à mieux le/la conseiller.",
        "Partagez votre expérience et vos conseils comme une option parmi d'autres, pas comme une décision déjà prise à sa place.",
        "Évitez de comparer son parcours à celui d'un frère, d'une sœur ou d'un cousin : chaque enfant a des aptitudes différentes, ce n'est pas une compétition.",
        "Si un désaccord persiste, un rendez-vous avec le conseiller d'orientation de l'établissement peut aider à objectiver la discussion avec un regard extérieur.",
        "Rappelez-vous que la motivation de l'enfant pour SA filière compte souvent plus, sur la durée, que la filière elle-même : un élève motivé réussit mieux qu'un élève qui subit un choix.",
    ];

    return [
        'cout'                 => $cout,
        'duree'                => $duree_txt,
        'debouches'            => $debouches,
        'si_avis_different'    => $conflit,
        'guide_accompagnement' => $guide,
    ];
}


// ----------------------------------------------------------------
// COMPARAISON : avis du parent vs recommandation du quiz
// ----------------------------------------------------------------
// Le parent a exprimé, en texte libre, l'orientation qu'il avait en
// tête pour son enfant. On la compare au domaine de la filière
// recommandée pour donner une réponse concrète plutôt qu'un message
// générique : "convergent" (même domaine) ou "différent" (domaines
// distincts), avec dans les deux cas une piste d'action.
function comparer_avis_parent(string $avis_parent, string $filiere_nom): array {
    $domaine_parent = extraire_domaine_ambition($avis_parent);
    $domaine_reco   = extraire_domaine_ambition($filiere_nom);

    if ($domaine_parent !== null && $domaine_reco !== null && $domaine_parent === $domaine_reco) {
        return [
            'convergence' => true,
            'texte' => "Bonne nouvelle : votre idée (\"$avis_parent\") et la recommandation ($filiere_nom) vont dans le même sens. "
                . "C'est un excellent point de départ pour en discuter avec votre enfant et affiner ensemble le choix précis d'établissement ou de spécialisation.",
        ];
    }

    return [
        'convergence' => false,
        'texte' => "Vous aviez plutôt en tête \"$avis_parent\", alors que la recommandation pointe vers $filiere_nom. "
            . "Ce n'est pas forcément contradictoire : les deux pistes peuvent partager des matières ou des compétences communes. "
            . "L'essentiel est d'en parler ouvertement avec votre enfant pour comprendre ce qui motive chaque option, avant de trancher — "
            . "et si besoin, le conseiller d'orientation peut vous aider à objectiver la comparaison.",
    ];
}

function normaliser_domaine(string $domaine): string {
    $texte = mb_strtolower($domaine, 'UTF-8');
    $texte = preg_replace('/[^a-z0-9]+/u', ' ', $texte);
    return trim(preg_replace('/\s+/', ' ', $texte));
}

// ----------------------------------------------------------------
// EXTRAIRE LE DOMAINE DE AMBITION
// ----------------------------------------------------------------
function extraire_domaine_ambition(string $ambition): ?string {
    $ambition_norm = normaliser_texte($ambition);

    $domaines_keywords = [
        'enseignement' => ['enseignant', 'professeur', 'prof', 'education', 'pedagogie', 'enseignement', 'instituteur'],
        'ingenierie' => ['ingenieur', 'genie', 'technologie', 'informatique', 'mecanique', 'electronique', 'robotique', 'developpeur', 'programmeur', 'ingenierie', 'genie civil'],
        'medecine' => ['medecin', 'medecine', 'sante', 'infirmier', 'infirmiere', 'pharmacie', 'pharmacien', 'soin', 'paramedical', 'chirurgien', 'chirurgienne', 'ambulancier', 'dentiste', 'sage femme'],
        'droit' => ['avocat', 'avocate', 'droit', 'justice', 'legal', 'juge', 'magistrat', 'notaire', 'juriste'],
        'economie' => ['entrepreneur', 'gestion', 'entreprise', 'economie', 'comptabilite', 'comptable', 'finance', 'banque', 'marketing', 'commerce', 'commercial'],
        'sciences_humaines' => ['journaliste', 'histoire', 'geographie', 'sociologie', 'psychologie', 'psychologue', 'communication', 'culture', 'relations internationales'],
        'sciences_appliquees' => ['agriculture', 'agronomie', 'environnement', 'urbanisme', 'architecture', 'architecte', 'logistique', 'transport', 'energie'],
        'securite' => ['pompier', 'sapeur', 'police', 'policier', 'gendarme', 'securite', 'surveillance', 'surete', 'defense', 'armee', 'militaire'],
    ];

    foreach ($domaines_keywords as $domaine => $keywords) {
        foreach ($keywords as $kw) {
            if (str_contains($ambition_norm, normaliser_texte($kw))) {
                return $domaine;
            }
        }
    }
    return null;
}

// ----------------------------------------------------------------
// GÉNÈRE LE CONTENU IA STRUCTURÉ (adapté au niveau)
// ----------------------------------------------------------------
function generer_contenu_ia(
    array $reponses,
    array $profession,
    string $serie,
    ?string $domaine_ambition
): array {
    $niveau = $reponses['niveau_scolaire'] ?? 'lycee';
    $est_3e = ($niveau === '3e');

    // --- CAS SPÉCIFIQUE 3e : orientation par voies avec appel Gemini ---
    if ($est_3e) {
        $voies            = generer_voies_3e($reponses, $domaine_ambition);
        $voie_recommandee = determiner_voie_recommandee($reponses, $domaine_ambition);

        // Récupérer la voie recommandée et ses détails
        $voie_reco = null;
        foreach ($voies as $v) {
            if ($v['cle'] === $voie_recommandee) { $voie_reco = $v; break; }
        }
        if (!$voie_reco) $voie_reco = $voies[0] ?? null;

        // --- APPEL GEMINI POUR LA 3e ---
        // Gemini reçoit le profil complet + les 3 voies déjà calculées par
        // le système (avec leurs lycées, séries, parcours) et est chargé de
        // rédiger des conseils personnalisés en langage naturel.
        // Si l'appel échoue, on retombe sur les blocs PHP statiques (fallback).
        $ia_3e = null;

        $ambition_3e    = trim($reponses['ambitions'] ?? '');
        $matieres_3e    = is_array($reponses['matieres_preferees'] ?? '')
            ? implode(', ', $reponses['matieres_preferees'])
            : ($reponses['matieres_preferees'] ?? '');
        $ville_3e       = trim($reponses['ville'] ?? 'Yaoundé');
        $budget_3e      = $reponses['budget_familial'] ?? 'non précisé';
        $logique_3e     = $reponses['competence_logique'] ?? 'moyen';
        $moy_fr         = $reponses['moyenne_francais'] ?? null;
        $moy_ma         = $reponses['moyenne_mathematiques'] ?? null;
        $moy_sc         = $reponses['moyenne_sciences'] ?? null;

        // Résumer les lycées de la voie recommandée pour le prompt
        $lycees_reco = array_slice($voie_reco['etablissements'] ?? [], 0, 3);
        $lycees_txt  = implode(' ; ', array_map(
            fn($l) => $l['nom'] . ' (' . ($l['ville'] ?? '') . ', ' . ($l['type'] ?? '') . ')',
            $lycees_reco
        ));
        $series_reco = implode(', ', $voie_reco['series_possibles'] ?? []);

        $prompt_3e = <<<PROMPT
Tu es un conseiller d'orientation scolaire bienveillant au Cameroun.

PROFIL DE L'ÉLÈVE (classe de 3e, en plein choix de voie) :
- Ambition / rêve exprimé : "$ambition_3e"
- Matières préférées : $matieres_3e
- Auto-évaluation en logique : $logique_3e
- Moyennes (si renseignées) — Français : {$moy_fr}/20, Maths : {$moy_ma}/20, Sciences : {$moy_sc}/20
- Ville : $ville_3e
- Budget familial indicatif : $budget_3e

RÉSULTAT DU SYSTÈME DE SCORING :
- Voie recommandée : {$voie_reco['titre']} (clé : $voie_recommandee)
- Séries possibles dans cette voie : $series_reco
- Lycées recommandés (filtrés par ville et budget) : $lycees_txt

RÈGLE ABSOLUE — bienveillance : ne jamais décourager l'élève. Si son niveau
est faible dans une matière, dis-lui concrètement QUOI renforcer et COMMENT,
pas que c'est difficile. Le rêve oriente, le niveau accompagne.

Réponds UNIQUEMENT avec un JSON valide (sans texte ni markdown autour) :
{
  "conseil_voie": "Explication bienveillante et personnalisée de pourquoi cette voie correspond au rêve et au profil de l'élève (2-3 phrases, mentionne le rêve exprimé).",
  "serie_precise": "La série la plus précise recommandée dans cette voie (ex: D plutôt que juste 'scientifique'), avec une justification courte.",
  "pourquoi_serie": "Pourquoi cette série précise plutôt qu'une autre dans la même voie.",
  "matieres_a_renforcer": "Quelles matières travailler maintenant pour réussir cette voie, avec des conseils concrets (jamais décourageant).",
  "debouches_voie": "Ce que cette voie ouvre concrètement après le bac (métiers, filières, exemples camerounais).",
  "message_parents": "Message bienveillant pour les parents sur ce choix de voie, en tenant compte du budget.",
  "roadmap_court": ["Action concrète dès maintenant (fin de 3e)", "Action 2", "Action 3 — mentionne les lycées recommandés ci-dessus"],
  "roadmap_moyen": ["Étape au lycée (2nde-Terminale)", "Étape 2"],
  "roadmap_long": ["Débouché après le bac", "Étape 2 long terme"]
}
PROMPT;

        $brut_3e = appeler_gemini($prompt_3e);

        if ($brut_3e !== null) {
            $nettoye = preg_replace('/^```json\s*|\s*```$/m', '', trim($brut_3e));
            $parsed  = json_decode($nettoye, true);
            $cles    = ['conseil_voie','serie_precise','pourquoi_serie','matieres_a_renforcer',
                        'debouches_voie','message_parents','roadmap_court','roadmap_moyen','roadmap_long'];
            if (is_array($parsed)
                && count(array_intersect_key(array_flip($cles), $parsed)) === count($cles)) {
                $ia_3e = $parsed;
            } else {
                // Log détaillé pour diagnostiquer
                $cles_manquantes = array_diff($cles, array_keys($parsed ?? []));
                error_log('Gemini 3e : structure invalide. Clés manquantes : ' . implode(', ', $cles_manquantes));
                error_log('Gemini 3e : brut reçu (200 premiers caractères) : ' . substr($brut_3e, 0, 200));
            }
        } else {
            error_log('Gemini 3e : appel null (timeout ou erreur réseau).');
        }

        // Construire les blocs (toujours nécessaires pour l'affichage des 3 voies)
        $blocs = [];

        $tmp_sc            = array_filter($voies, fn($v) => $v['cle'] === 'scientifique');
        $voie_scientifique = reset($tmp_sc) ?: [];
        $blocs['scientifique'] = [
            'titre'         => 'Voie Scientifique',
            'conseil'       => ($ia_3e && $voie_recommandee === 'scientifique')
                ? $ia_3e['conseil_voie']
                : 'Cette voie te prépare aux études supérieures en sciences, technologie, médecine ou ingénierie.',
            'action'        => ($ia_3e && $voie_recommandee === 'scientifique')
                ? $ia_3e['pourquoi_serie']
                : 'Choisis la série C (maths/physique) ou D (SVT/biologie) dès la seconde.',
            'parcours'      => $voie_scientifique['parcours'] ?? [],
            'etablissements'=> $voie_scientifique['etablissements'] ?? [],
            'metiers'       => $voie_scientifique['filieres_potentielles'] ?? [],
        ];

        $tmp_li           = array_filter($voies, fn($v) => $v['cle'] === 'langue');
        $voie_litteraire  = reset($tmp_li) ?: [];
        $langue_choisie   = $reponses['langue_choisie'] ?? 'Anglais';
        $blocs['litteraire'] = [
            'titre'         => "Voie Littéraire (option $langue_choisie)",
            'conseil'       => ($ia_3e && $voie_recommandee === 'langue')
                ? $ia_3e['conseil_voie']
                : "Cette voie ouvre vers le droit, le journalisme, l'enseignement, les relations internationales.",
            'action'        => ($ia_3e && $voie_recommandee === 'langue')
                ? $ia_3e['pourquoi_serie']
                : "Choisis la série A ou B en seconde, avec une option renforcée en $langue_choisie.",
            'parcours'      => $voie_litteraire['parcours'] ?? [],
            'etablissements'=> $voie_litteraire['etablissements'] ?? [],
            'metiers'       => $voie_litteraire['filieres_potentielles'] ?? [],
        ];

        $tmp_te           = array_filter($voies, fn($v) => $v['cle'] === 'technique');
        $voie_technique   = reset($tmp_te) ?: [];
        $blocs['technique'] = [
            'titre'         => 'Voie Technique (Séries F/G)',
            'conseil'       => ($ia_3e && $voie_recommandee === 'technique')
                ? $ia_3e['conseil_voie']
                : 'La voie technique te forme concrètement à un métier : génie civil, mécanique, électronique, gestion, commerce...',
            'action'        => ($ia_3e && $voie_recommandee === 'technique')
                ? $ia_3e['pourquoi_serie']
                : 'Oriente-toi vers un lycée technique proposant les séries F (industrielles) ou G (gestion/commerce).',
            'parcours'      => $voie_technique['parcours'] ?? [],
            'etablissements'=> $voie_technique['etablissements'] ?? [],
            'metiers'       => $voie_technique['filieres_potentielles'] ?? [],
        ];

        // Message établissement (IA ou fallback statique)
        $message_etablissement = $ia_3e
            ? $ia_3e['message_parents']
            : (($voie_recommandee === 'technique')
                ? 'Pour réussir dans cette voie, cherche un lycée technique dans ta ville.'
                : 'Les lycées généraux proposent les séries scientifiques et littéraires.');

        // Roadmap (IA ou fallback statique)
        if ($ia_3e) {
            $roadmap = [
                'court' => $ia_3e['roadmap_court'],
                'moyen' => $ia_3e['roadmap_moyen'],
                'long'  => $ia_3e['roadmap_long'],
            ];
        } elseif ($voie_reco) {
            $series      = implode(', ', $voie_reco['series_possibles'] ?? ['A', 'C', 'D']);
            $liste_lycees = $lycees_txt ?: 'les lycées proches de chez toi';
            $roadmap = [
                'court' => [
                    "Choisis la voie {$voie_reco['titre']} dès la fin de la 3e — séries possibles : $series.",
                    "Consulte les lycées recommandés : $liste_lycees.",
                    "Prépare ton dossier d'inscription en 2nde pour la rentrée prochaine.",
                ],
                'moyen' => [
                    "Suis le parcours de la voie choisie au lycée.",
                    "Renforce tes compétences dans les matières clés de cette voie.",
                ],
                'long' => [
                    "Obtiens ton bac dans la série choisie.",
                    "Prépare les concours ou dossiers d'entrée en enseignement supérieur.",
                ],
            ];
        } else {
            $roadmap = [
                'court' => ["Identifie la voie qui te correspond.", "Prépare ton dossier d'inscription en 2nde."],
                'moyen' => ["Suis les parcours proposés pour ta voie."],
                'long'  => ["Prépare ton entrée dans l'enseignement supérieur."],
            ];
        }

        return [
            'type'                  => 'orientation_3e',
            'blocs'                 => $blocs,
            'message_etablissement' => $message_etablissement,
            'voie_recommandee'      => $voie_recommandee,
            'roadmap'               => $roadmap,
            // Champs IA enrichis, utilisés dans generer_recommandation()
            // pour construire reponses_ia (conseil_voie, serie_precise, etc.)
            'ia_3e'                 => $ia_3e,
        ];
    }

    // --- CAS NON-3E : comportement existant avec Gemini ou secours ---
    $ville = trim($reponses['ville'] ?? 'Yaoundé');
    $ambition = trim($reponses['ambitions'] ?? '');
    $matieres = is_array($reponses['matieres_preferees'] ?? '')
        ? implode(', ', $reponses['matieres_preferees'])
        : ($reponses['matieres_preferees'] ?? '');
    $competence_logique = $reponses['competence_logique'] ?? 'moyen';
    $budget = $reponses['budget_familial'] ?? 'non précisé';
    $moyenne_cle = $reponses['moyenne_matiere_cle'] ?? null;
    $moyenne_txt = $moyenne_cle !== null
        ? "{$moyenne_cle}/20 dans la matière la plus liée à son rêve"
        : 'non renseignée';

    $etablissements_txt = '';
    foreach (['publics', 'prives'] as $type) {
        foreach (array_slice($profession['etablissements_cameroun'][$type] ?? [], 0, 3) as $etab) {
            $etablissements_txt .= "- {$etab['nom']} ({$etab['ville']})\n";
        }
    }

    // BUGFIX : certains métiers (ex: Pilote de Ligne Aérienne) n'ont aucun
    // établissement camerounais. Sans cette info, Gemini invente un conseil
    // vague ("recherche activement des écoles...") au lieu d'utiliser les
    // écoles étrangères et la note explicative déjà présentes dans nos
    // données. On les ajoute systématiquement au prompt pour que l'IA les
    // utilise en priorité quand le Cameroun n'offre pas cette formation.
    $note_etablissement = $profession['etablissements_cameroun']['note'] ?? '';
    $etablissements_etranger_txt = '';
    foreach (array_slice($profession['etablissements_etranger'] ?? [], 0, 4) as $etab) {
        $etablissements_etranger_txt .= "- {$etab['nom']} ({$etab['pays']})\n";
    }

    $opportunites = $profession['opportunites'] ?? [];
    if (is_array($opportunites)) {
        $opportunites = implode(', ', $opportunites);
    }

    // ----- PROMPT AMÉLIORÉ AVEC INSTRUCTION POUR ROADMAP CONCRÈTE -----
    $prompt = <<<PROMPT
Tu es un conseiller d'orientation scolaire bienveillant au Cameroun.

PROFIL DE L'ÉLÈVE :
- Niveau scolaire : $niveau
- Rêve / ambition exprimée : "$ambition"
- Matières préférées : $matieres
- Auto-évaluation en logique/résolution de problèmes : $competence_logique
- Moyenne actuelle dans la matière la plus liée à son rêve : $moyenne_txt
- Ville : $ville
- Budget familial indicatif : $budget

MÉTIER RECOMMANDÉ PAR LE SYSTÈME (basé sur le rêve de l'élève en priorité) :
{$profession['nom']} — domaine {$profession['domaine']}
Série conseillée : $serie
Durée de formation : {$profession['duree_formation']}
Diplôme obtenu : {$profession['diplome']}
Débouchés : $opportunites
Établissements camerounais de référence :
$etablissements_txt
Note sur la formation au Cameroun (le cas échéant) : $note_etablissement
Établissements à l'étranger reconnus pour ce métier (à utiliser si aucun
établissement camerounais n'est listé ci-dessus, ou en complément) :
$etablissements_etranger_txt

RÈGLE IMPORTANTE (établissements) : ne dis JAMAIS à l'élève de "chercher" ou
"se renseigner" sans lui donner de noms précis. Si la liste camerounaise
ci-dessus est vide, cite explicitement 2 à 3 établissements étrangers
listés ci-dessus dans ta réponse q3 (Où commencer ?) et dans roadmap_long,
et mentionne la note sur la formation au Cameroun si elle existe.

RÈGLE IMPORTANTE : si l'auto-évaluation en logique est "faible"/"moyen", ou
si la moyenne renseignée est en dessous de 12/20, NE JAMAIS décourager
l'élève ni remettre en cause son rêve ou la série recommandée. Dans la
réponse q2 (Ai-je le profil ?) et dans roadmap_moyen, indique plutôt, avec
bienveillance et de façon concrète, quelles matières précises il devrait
renforcer pour progresser vers son objectif (cite la matière par son nom).

Réponds UNIQUEMENT avec un objet JSON valide (sans texte avant/après, sans
balises markdown), avec exactement cette structure :
{
  "q1": "réponse à : que vais-je faire ?",
  "q2": "réponse à : ai-je le profil ? (bienveillante, jamais décourageante)",
  "q3": "réponse à : où commencer ? (mentionne les établissements ci-dessus)",
  "q4": "réponse à : comment commencer concrètement ?",
  "q5": "réponse à : quels débouchés ?",
  "q6": "réponse à : combien de temps ça prend ?",
  "q7": "réponse à : est-ce que ça va me plaire ?",
  "roadmap_court": ["étape 1", "étape 2", "étape 3"],
  "roadmap_moyen": ["étape 1", "étape 2"],
  "roadmap_long": ["étape 1", "étape 2"]
}

IMPORTANT pour les roadmaps : fournis des étapes CONCRÈTES et PERSONNALISÉES,
en mentionnant les établissements, la série recommandée, la ville, et des repères
temporels réalistes (ex: dès la rentrée, avant la fin du premier trimestre,
en fin d'année scolaire). Chaque étape doit être une action précise et réalisable,
pas un conseil vague comme "parle avec ton conseiller". Utilise les données
fournies ci-dessus pour personnaliser chaque étape.
PROMPT;

    $brut = appeler_gemini($prompt);
    $parsed = null;

    if ($brut !== null) {
        $nettoye = trim($brut);
        $nettoye = preg_replace('/^```json\s*|\s*```$/m', '', $nettoye);
        $tentative = json_decode($nettoye, true);
        $cles_attendues = ['q1','q2','q3','q4','q5','q6','q7','roadmap_court','roadmap_moyen','roadmap_long'];
        if (is_array($tentative) && count(array_intersect_key(array_flip($cles_attendues), $tentative)) === count($cles_attendues)) {
            $parsed = $tentative;
        } else {
            error_log('Gemini : JSON reçu mais structure invalide, repli sur templates PHP.');
        }
    }

    if ($parsed !== null) {
        return [
            'source' => 'ia',
            'reponses' => [
                'q1' => $parsed['q1'], 'q2' => $parsed['q2'], 'q3' => $parsed['q3'],
                'q4' => $parsed['q4'], 'q5' => $parsed['q5'], 'q6' => $parsed['q6'], 'q7' => $parsed['q7'],
            ],
            'roadmap' => [
                'court' => $parsed['roadmap_court'],
                'moyen' => $parsed['roadmap_moyen'],
                'long'  => $parsed['roadmap_long'],
            ],
        ];
    }

    // Mode de secours
    return [
        'source' => 'secours',
        'reponses' => construire_reponses_ia($reponses, $profession, $serie),
        'roadmap'  => construire_roadmap($reponses, $profession, $serie),
    ];
}

// ----------------------------------------------------------------
// APPEL À GEMINI
// ----------------------------------------------------------------
function appeler_gemini(string $prompt, ?string $cleApi = null): ?string {
    $cleApi = $cleApi ?: (defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '');
    if ($cleApi === '') return null;

    // BUGFIX : depuis la migration de Google vers les clés "Auth" (préfixe
    // AQ.), la clé doit être envoyée dans le header x-goog-api-key et non
    // plus dans l'URL via ?key=... (ancien format de clés "Standard" AIza...).
    // Voir https://ai.google.dev/gemini-api/docs/api-key — sans ce header,
    // Google renvoie une erreur d'authentification et le code retombe
    // silencieusement sur le mode de secours.
    $url  = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';
    $body = json_encode([
    'contents'        => [['parts' => [['text' => $prompt]]]],
    'generationConfig' => [
        'temperature'     => 0.7,
        'maxOutputTokens' => 2048,
        'thinkingConfig'  => ['thinkingBudget' => 0],
    ],
   ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $cleApi,
        ],
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false || $err || $code !== 200) {
        // On journalise aussi le corps de la réponse d'erreur (souvent
        // plus parlant que le seul code HTTP pour diagnostiquer un
        // problème d'authentification ou de quota).
        error_log("Gemini erreur $code : $err | Réponse : " . substr((string)$resp, 0, 500));
        return null;
    }

    $data = json_decode($resp, true);
    return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
}

// ================================================================
// CHATBOT DE CONSEILS D'ÉTUDE (2nde / 1ère)
// ================================================================

// Récupère les notes d'un élève, groupées par matière puis séquence
function recuperer_notes_eleve(int $idEleve): array {
    $st = db()->prepare('SELECT matiere, sequence, note, note_max FROM notes WHERE id_eleve = ? ORDER BY matiere, sequence');
    $st->execute([$idEleve]);
    $rows = $st->fetchAll();

    $parMatiere = [];
    foreach ($rows as $r) {
        $parMatiere[$r['matiere']][] = $r;
    }
    return $parMatiere;
}

// Construit un résumé textuel des notes, lisible pour le prompt Gemini
function resumer_notes_pour_prompt(array $notesParMatiere): string {
    if (empty($notesParMatiere)) {
        return "Aucune note enregistrée pour l'instant.";
    }
    $lignes = [];
    foreach ($notesParMatiere as $matiere => $notes) {
        $vals = array_map(fn($n) => round((float)$n['note'], 1) . '/' . round((float)$n['note_max']), $notes);
        $moyenne = array_sum(array_map(fn($n) => (float)$n['note'] / (float)$n['note_max'] * 20, $notes)) / count($notes);
        $lignes[] = "- $matiere : " . implode(', ', $vals) . " (moyenne ≈ " . round($moyenne, 1) . "/20)";
    }
    return implode("\n", $lignes);
}

// Charge l'historique de conversation d'un élève avec le coach
function charger_historique_chatbot(int $idEleve, int $limite = 20): array {
    $st = db()->prepare('SELECT role, contenu FROM chatbot_messages WHERE id_eleve = ? ORDER BY id ASC LIMIT ?');
    $st->bindValue(1, $idEleve, PDO::PARAM_INT);
    $st->bindValue(2, $limite, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

// Enregistre un message dans l'historique
function enregistrer_message_chatbot(int $idEleve, string $role, string $contenu): void {
    $st = db()->prepare('INSERT INTO chatbot_messages (id_eleve, role, contenu) VALUES (?, ?, ?)');
    $st->execute([$idEleve, $role, $contenu]);
}

// Construit le prompt complet (instructions + notes + historique) et
// appelle Gemini pour obtenir la prochaine réponse du coach.
function chatbot_repondre(int $idEleve, string $prenom, array $historique): ?string {
    $notes = recuperer_notes_eleve($idEleve);
    $resumeNotes = resumer_notes_pour_prompt($notes);

    $nbMessagesCoach = count(array_filter($historique, fn($m) => $m['role'] === 'coach'));

    $systeme = <<<TXT
Tu es "Coach ParcoursAvenir", un assistant bienveillant qui aide un(e) élève camerounais(e) de 2nde ou 1ère à mieux étudier.

RÈGLE ABSOLUE : avant de donner le moindre conseil de méthode de travail, tu dois D'ABORD poser 2 à 3 questions courtes et concrètes pour comprendre :
- les matières où il/elle se sent en difficulté (ressenti, pas juste les notes),
- le temps qu'il/elle peut consacrer à l'étude chaque jour,
- sa façon d'apprendre qui marche le mieux pour lui/elle (lecture, vidéos, exercices pratiques, groupe, répétition...).

Ne pose ces questions qu'UNE SEULE FOIS au début de la conversation, pas à chaque message. Si l'élève a déjà répondu à ces questions dans l'historique ci-dessous, NE LES REPOSE PAS : passe directement à des conseils concrets et personnalisés.

Une fois les réponses obtenues, donne des conseils de méthodes de travail concrets, matière par matière si pertinent, en croisant SES notes réelles ci-dessous (points faibles à renforcer en priorité, points forts à consolider) ET ses réponses sur son style d'apprentissage et son temps disponible.

Style : tutoiement, phrases courtes, ton encourageant et concret (pas de blabla théorique), adapté à un lycéen camerounais. Réponses de 3 à 6 phrases maximum, sauf si l'élève demande plus de détails. N'utilise pas de markdown avec des étoiles pour le gras, écris en texte simple.

Prénom de l'élève : $prenom

Notes de l'élève par séquence :
$resumeNotes
TXT;

    $transcript = '';
    foreach ($historique as $m) {
        $label = $m['role'] === 'eleve' ? 'Élève' : 'Coach';
        $transcript .= "$label : " . $m['contenu'] . "\n";
    }

    $consigneFinale = $nbMessagesCoach === 0
        ? "\nC'est le tout début de la conversation. Salue $prenom brièvement et pose directement tes 2-3 questions de diagnostic."
        : "\nContinue la conversation de façon naturelle, réponds au dernier message de l'élève.";

    $prompt = $systeme . "\n\nConversation jusqu'ici :\n" . $transcript . $consigneFinale . "\nCoach :";

    $cleChatbot = (defined('CHATBOT_GEMINI_API_KEY') && CHATBOT_GEMINI_API_KEY !== '')
        ? CHATBOT_GEMINI_API_KEY
        : (defined('GEMINI_API_KEY') ? GEMINI_API_KEY : null);

    $reponse = appeler_gemini($prompt, $cleChatbot);

    if ($reponse === null) {
        // Mode de secours si Gemini est indisponible
        return $nbMessagesCoach === 0
            ? "Salut $prenom ! Avant de te donner des conseils, dis-moi : quelles matières te semblent les plus difficiles en ce moment ? Combien de temps peux-tu consacrer à l'étude chaque jour ? Et tu apprends mieux comment : en lisant, en regardant des vidéos, ou en pratiquant des exercices ?"
            : "Merci pour ta réponse ! (Le service de conseils est momentanément indisponible, réessaie dans un instant.)";
    }

    return trim($reponse);
}

// ================================================================
// FONCTIONS POUR LES VOIES EN 3e
// ================================================================

function charger_base_lycees(): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $fichier = __DIR__ . '/../database/lycees_db.json';
    if (!file_exists($fichier)) {
        $cache = [];
        return $cache;
    }

    $json = json_decode(file_get_contents($fichier), true);
    if (!is_array($json) || !isset($json['lycees'])) {
        $cache = [];
        return $cache;
    }

    $cache = $json['lycees'];
    return $cache;
}

function lycees_par_voie_et_ville(string $voie, string $ville, string $budget): array {
    $lycees = charger_base_lycees();
    $resultats = [];

    $voie = normaliser_texte($voie);
    $lycees_filtres = array_filter($lycees, function ($lycee) use ($voie) {
        if (!isset($lycee['voies']) || !is_array($lycee['voies'])) {
            return false;
        }
        foreach ($lycee['voies'] as $v) {
            if (normaliser_texte($v) === $voie) {
                return true;
            }
        }
        return false;
    });

    $ville_norm = normaliser_texte($ville);
    $de_la_ville = [];
    $autres = [];

    foreach ($lycees_filtres as $lycee) {
        $lycee_ville_norm = normaliser_texte($lycee['ville'] ?? '');
        if ($ville_norm !== '' && $lycee_ville_norm === $ville_norm) {
            $de_la_ville[] = $lycee;
        } else {
            $autres[] = $lycee;
        }
    }

    shuffle($autres);

    if ($budget === 'faible' || $budget === 'non_renseigne') {
        usort($de_la_ville, function ($a, $b) {
            $typeA = ($a['type'] ?? 'Publique') === 'Publique' ? 0 : 1;
            $typeB = ($b['type'] ?? 'Publique') === 'Publique' ? 0 : 1;
            return $typeA - $typeB;
        });
        usort($autres, function ($a, $b) {
            $typeA = ($a['type'] ?? 'Publique') === 'Publique' ? 0 : 1;
            $typeB = ($b['type'] ?? 'Publique') === 'Publique' ? 0 : 1;
            return $typeA - $typeB;
        });
    }

    $resultats = array_slice($de_la_ville, 0, 3);
    $complement = array_slice($autres, 0, 5 - count($resultats));
    $resultats = array_merge($resultats, $complement);

    return array_slice($resultats, 0, 5);
}

function parcours_explicite_par_voie(string $voie): array {
    $parcours = [
        'langue' => [
            "3e : Choisis la voie littéraire et linguistique, en lien avec tes goûts pour les langues, la littérature et les sciences humaines.",
            "2nde : Tu intègres la série A (Littéraire) ou B (Sciences humaines) selon ton projet.",
            "1ère et Terminale : Approfondissement en philosophie, histoire, langues, et option selon ta spécialité.",
            "Après le Bac : Université (Lettres, Droit, Sciences politiques), écoles de journalisme, ou formations en communication et relations internationales.",
        ],
        'scientifique' => [
            "3e : Choisis la voie scientifique, adaptée à ton intérêt pour les mathématiques et les sciences.",
            "2nde : Tu intègres la série C (Mathématiques et Sciences physiques) ou D (Sciences et SVT) selon tes préférences.",
            "1ère et Terminale : Spécialisation en mathématiques, physique-chimie ou SVT, avec préparation aux concours.",
            "Après le Bac : Grandes écoles (Polytechnique, Médecine, ENS), universités scientifiques, ou écoles d'ingénieurs.",
        ],
        'technique' => [
            "3e : Choisis la voie technique en fin d'année, en lien avec ton projet professionnel.",
            "2nde technique : Tu intègres une série technique (ex: F1-F4 pour l'industriel, G1-G3 pour la gestion/commerce) selon ton domaine d'intérêt.",
            "1ère et Terminale technique : Spécialisation progressive dans ta filière, stages pratiques recommandés.",
            "Après le Bac technique : BTS, certificat professionnel, ou entrée directe en emploi qualifié selon la filière.",
        ],
    ];

    return $parcours[$voie] ?? [];
}

function filieres_potentielles_par_voie(string $voie): array {
    $professions = obtenir_professions();
    $resultats = [];

    foreach ($professions as $p) {
        $nom = $p['nom'] ?? '';
        if ($nom === '') continue;

        $serie = $p['serie'] ?? '';
        $domaine = $p['domaine'] ?? '';

        $ok = false;
        if ($voie === 'technique') {
            if (preg_match('/^[FG]\d?/', $serie)) {
                $ok = true;
            } elseif (str_contains(normaliser_texte($domaine), 'technique')) {
                $ok = true;
            }
        } elseif ($voie === 'langue') {
            if (str_contains(normaliser_texte($domaine), 'enseignement') ||
                str_contains(normaliser_texte($domaine), 'sciences_humaines') ||
                str_contains(normaliser_texte($domaine), 'droit') ||
                str_contains(normaliser_texte($domaine), 'communication')) {
                $ok = true;
            }
        } elseif ($voie === 'scientifique') {
            if (str_contains(normaliser_texte($domaine), 'ingenierie') ||
                str_contains(normaliser_texte($domaine), 'medecine') ||
                str_contains(normaliser_texte($domaine), 'sciences_appliquees') ||
                str_contains(normaliser_texte($domaine), 'securite') ||
                str_contains(normaliser_texte($domaine), 'economie')) {
                $ok = true;
            }
        }

        if ($ok) {
            $resultats[] = $nom;
        }
    }

    $resultats = array_unique($resultats);
    return array_slice($resultats, 0, 6);
}

function determiner_voie_recommandee(array $reponses, ?string $domaine_ambition): string {
    $matieres = $reponses['matieres_preferees'] ?? [];
    if (is_string($matieres)) {
        $matieres = explode(',', $matieres);
    }

    if (in_array('technique', $matieres, true)) {
        return 'technique';
    }

    if ($domaine_ambition) {
        $domaine_norm = normaliser_texte($domaine_ambition);
        $scientifiques = ['ingenierie', 'medecine', 'sciences_appliquees', 'sciences'];
        if (in_array($domaine_norm, $scientifiques, true)) {
            return 'scientifique';
        }
        $litteraires = ['droit', 'sciences_humaines', 'enseignement'];
        if (in_array($domaine_norm, $litteraires, true) &&
            (in_array('litterature', $matieres, true) || in_array('langues', $matieres, true))) {
            return 'langue';
        }
    }

    if (in_array('mathematiques', $matieres, true) && in_array('sciences', $matieres, true)) {
        return 'scientifique';
    }

    if (in_array('litterature', $matieres, true) || in_array('langues', $matieres, true)) {
        return 'langue';
    }

    return 'scientifique';
}

function generer_voies_3e(array $reponses, ?string $domaine_ambition): array {
    $voies = ['langue', 'scientifique', 'technique'];
    $recommandee = determiner_voie_recommandee($reponses, $domaine_ambition);

    $series_par_voie = [
        'langue' => ['A', 'B'],
        'scientifique' => ['C', 'D', 'E'],
        'technique' => ['F1', 'F2', 'F3', 'F4', 'G1', 'G2', 'G3'],
    ];

    $titres = [
        'langue' => 'Voie littéraire et langues',
        'scientifique' => 'Voie scientifique',
        'technique' => 'Voie technique',
    ];

    $resultat = [];
    foreach ($voies as $cle) {
        $resultat[] = [
            'cle' => $cle,
            'titre' => $titres[$cle],
            'recommandee' => ($cle === $recommandee),
            'series_possibles' => $series_par_voie[$cle] ?? [],
            'filieres_potentielles' => filieres_potentielles_par_voie($cle),
            'parcours' => parcours_explicite_par_voie($cle),
            'etablissements' => lycees_par_voie_et_ville(
                $cle,
                trim($reponses['ville'] ?? ''),
                $reponses['budget_familial'] ?? 'non_renseigne'
            ),
        ];
    }

    return $resultat;
}

// ----------------------------------------------------------------
// GÉNÈRE LA RECOMMANDATION COMPLÈTE
// ----------------------------------------------------------------
function generer_recommandation(array $reponses): array {
    $res = meilleure_filiere($reponses);
    $profession = recommander_profession($reponses);
    $filiere = $profession['nom'] ?? $res['filiere']['nom'] ?? 'Orientation générale';
    $score = $res['score'];
    $confiance = $score >= 75 ? 'eleve' : ($score >= 50 ? 'moyen' : 'faible');

    $domaine_ambition = extraire_domaine_ambition($reponses['ambitions'] ?? '');
    $serie = recommander_series_pour_profession($reponses, $profession);
    $etablissements = formater_etablissements_profession($profession);
    if (empty($etablissements) && $domaine_ambition) {
        $etablissements = etablissements_referentiel()[$domaine_ambition] ?? [];
    }

    $contenu = generer_contenu_ia($reponses, $profession, $serie, $domaine_ambition);

    // Gestion du cas 3e
    if (isset($contenu['type']) && $contenu['type'] === 'orientation_3e') {
        // Construire les réponses à partir des blocs pour compatibilité
        $blocs = $contenu['blocs'];
        $voie_recommandee = $contenu['voie_recommandee'] ?? determiner_voie_recommandee($reponses, $domaine_ambition);

        // BUGFIX : determiner_voie_recommandee() renvoie 'langue', mais le
        // tableau $blocs utilise la clé 'litteraire' pour cette même voie.
        // Sans cette table de correspondance, $blocs[$voie_recommandee]
        // était introuvable dès que la voie recommandée était 'langue'.
        $cle_bloc = ['langue' => 'litteraire', 'scientifique' => 'scientifique', 'technique' => 'technique'];
        $bloc_recommande = $blocs[$cle_bloc[$voie_recommandee] ?? 'scientifique'] ?? reset($blocs);

        // Récupère la voie recommandée telle que générée par generer_voies_3e()
        // pour avoir la liste précise de ses séries possibles.
        $voies_3e_tmp = generer_voies_3e($reponses, $domaine_ambition);
        $voie_reco_detail = null;
        foreach ($voies_3e_tmp as $v) {
            if ($v['cle'] === $voie_recommandee) { $voie_reco_detail = $v; break; }
        }
        $series_possibles = $voie_reco_detail['series_possibles'] ?? [];
        // Si la série calculée par recommander_series_pour_profession() fait
        // bien partie des séries de la voie recommandée, on la garde (plus
        // précise, ex: "F4" plutôt que juste "technique"). Sinon on retombe
        // sur la première série possible de la voie.
        $serie_precise = in_array($serie, $series_possibles, true) ? $serie : ($series_possibles[0] ?? $serie);

        // Matières à renforcer : bienveillant, jamais décourageant (cf.
        // principe validé : "le rêve oriente, le niveau accompagne"),
        // mais désormais PRÉCIS grâce aux 3 moyennes distinctes (Français,
        // Mathématiques, Sciences) au lieu d'une seule moyenne vague.
        $moy_francais = $reponses['moyenne_francais'] ?? null;
        $moy_maths = $reponses['moyenne_mathematiques'] ?? null;
        $moy_sciences = $reponses['moyenne_sciences'] ?? null;
        $competence_logique = $reponses['competence_logique'] ?? 'moyen';

        // Matières pertinentes selon la voie recommandée, avec leur libellé
        $matieres_par_voie = [
            'scientifique' => ['mathematiques' => 'Mathématiques', 'sciences' => 'Sciences (Physique/SVT)'],
            'technique'    => ['mathematiques' => 'Mathématiques', 'sciences' => 'Sciences (Physique/SVT)'],
            'langue'       => ['francais' => 'Français'],
        ];
        $moyennes_disponibles = ['francais' => $moy_francais, 'mathematiques' => $moy_maths, 'sciences' => $moy_sciences];
        $pertinentes = $matieres_par_voie[$voie_recommandee] ?? $matieres_par_voie['scientifique'];

        // Ne garder que les matières pertinentes pour lesquelles l'élève a
        // renseigné une moyenne (le champ est optionnel).
        $renseignees = [];
        foreach ($pertinentes as $cle => $label) {
            if ($moyennes_disponibles[$cle] !== null) {
                $renseignees[$cle] = ['label' => $label, 'valeur' => $moyennes_disponibles[$cle]];
            }
        }

        if (empty($renseignees)) {
            // Aucune moyenne renseignée : conseil générique par défaut
            $matieres_a_renforcer = "Tu n'as pas renseigné de moyennes précises. Dès que possible, indique-nous tes notes en "
                . implode(' et ', $pertinentes) . " pour un conseil plus précis sur quoi renforcer.";
        } else {
            // Trie du plus faible au plus fort pour identifier la priorité
            uasort($renseignees, fn($a, $b) => $a['valeur'] <=> $b['valeur']);
            $plus_faible = reset($renseignees);

            if ($plus_faible['valeur'] < 10) {
                $matieres_a_renforcer = "Ta moyenne en {$plus_faible['label']} (environ {$plus_faible['valeur']}/20) mérite une attention particulière : "
                    . "c'est la matière sur laquelle mettre l'accent en priorité pour bien démarrer ta 2nde. "
                    . "Rien d'inquiétant, avec un peu de régularité tu peux vite progresser.";
            } elseif ($plus_faible['valeur'] < 12) {
                $matieres_a_renforcer = "Ta moyenne en {$plus_faible['label']} (environ {$plus_faible['valeur']}/20) montre une marge de progression. "
                    . "C'est la matière à travailler en priorité pour consolider ton dossier avant la 2nde.";
            } else {
                // Toutes les matières pertinentes sont déjà correctes
                $noms = array_map(fn($m) => $m['label'], $renseignees);
                $matieres_a_renforcer = "Tes moyennes en " . implode(' et ', $noms) . " sont déjà de bons points d'appui pour cette voie. "
                    . "Continue sur cette lancée, et vise l'excellence dans ces matières pour te démarquer.";
            }

            if ($competence_logique === 'faible') {
                $matieres_a_renforcer .= " Pense aussi à t'entraîner régulièrement en logique et résolution de problèmes, ça t'aidera dans toutes les matières scientifiques.";
            }
        }

        // Débouchés : réutilise les métiers déjà calculés pour cette voie
        $metiers_voie = $bloc_recommande['metiers'] ?? [];
        $debouches_voie = !empty($metiers_voie)
            ? "Cette voie peut mener vers des métiers comme : " . implode(', ', array_slice($metiers_voie, 0, 5)) . "."
            : "Cette voie ouvre vers plusieurs métiers liés à ton domaine d'intérêt — ton conseiller d'orientation pourra t'en dire plus.";

        // Message pour les parents : rassurant, tenant compte du budget familial
        $budget = $reponses['budget_familial'] ?? 'non_renseigne';
        $etabs_voie = array_slice($voie_reco_detail['etablissements'] ?? [], 0, 2);
        $noms_etabs = array_map(fn($e) => $e['nom'] . ' (' . ($e['ville'] ?? '') . ')', $etabs_voie);
        $etabs_txt = !empty($noms_etabs) ? implode(' ou ' , $noms_etabs) : 'un établissement proche de chez vous';
        if ($budget === 'faible') {
            $message_parents = "Cette orientation est réalisable avec un budget familial modeste : nous avons privilégié des établissements publics comme $etabs_txt.";
        } else {
            $message_parents = "Cette orientation correspond au profil et aux ambitions de votre enfant. Des établissements comme $etabs_txt peuvent l'accueillir dès la 2nde.";
        }

        // Si Gemini a répondu pour la 3e, ses champs remplacent les templates.
        // Sinon, on garde les valeurs calculées par templates (fallback).
        $ia_3e_result = $contenu['ia_3e'] ?? null;

        $reponses_ia = [
            'conseil_voie'         => $ia_3e_result['conseil_voie'] ?? ($bloc_recommande['conseil'] ?? ''),
            'serie_precise'        => $ia_3e_result['serie_precise'] ?? $serie_precise,
            'pourquoi_serie'       => $ia_3e_result['pourquoi_serie'] ?? ($bloc_recommande['action'] ?? ''),
            'matieres_a_renforcer' => $ia_3e_result['matieres_a_renforcer'] ?? $matieres_a_renforcer,
            'debouches_voie'       => $ia_3e_result['debouches_voie'] ?? $debouches_voie,
            'message_parents'      => $ia_3e_result['message_parents'] ?? $message_parents,
        ];
        // Roadmap générique (déjà personnalisée ci-dessus, mais on garde celle de $contenu si elle existe)
        $roadmap = $contenu['roadmap'] ?? [
            'court' => [
                "Identifie la voie qui te correspond le mieux.",
                "Consulte les établissements recommandés pour cette voie.",
                "Prépare ton dossier d'inscription en 2nde."
            ],
            'moyen' => [
                "Suis les parcours proposés pour ta voie au lycée.",
                "Participe à des stages ou clubs en lien avec ton projet."
            ],
            'long' => [
                "Prépare les concours ou les dossiers d'entrée dans les écoles supérieures.",
                "Construis ton réseau et affine ton projet professionnel."
            ]
        ];
        // Stocker aussi les blocs pour un affichage spécifique
        $voies_3e = generer_voies_3e($reponses, $domaine_ambition);
        return [
            'filiere' => $filiere,
            'profession' => $profession,
            'score' => $score,
            'confiance' => $confiance,
            'serie_recommandee' => $serie,
            'reponses' => $reponses_ia,
            'fdr_court' => implode("\n", $roadmap['court']),
            'fdr_moyen' => implode("\n", $roadmap['moyen']),
            'fdr_long' => implode("\n", $roadmap['long']),
            'etablissements' => [], // ← VIDÉ pour les 3e (PROBLÈME 1)
            'domaine' => $profession['domaine'] ?? $domaine_ambition,
            'source_ia' => $ia_3e_result ? 'ia' : 'secours',
            'voies_3e' => $voies_3e,
            'blocs_3e' => $blocs,
            'message_etablissement' => $contenu['message_etablissement'],
        ];
    }

    // Cas non-3e : comportement inchangé + plusieurs pistes réalisables
    $reponses_ia = $contenu['reponses'];
    $roadmap = $contenu['roadmap'];
    $voies_3e = null;

    // Pour le lycée et les nouveaux bacheliers, on ne se limite jamais à
    // UNE seule proposition : on ajoute d'autres pistes réalisables,
    // utile en particulier quand l'élève n'a pas encore d'ambition précise.
    $alternatives = [];
    if (in_array($reponses['niveau_scolaire'] ?? '', ['lycee', 'bachelier'], true)) {
        $alternatives = alternatives_realisables($reponses, $profession, 3);
    }

    // Message dédié au parent (coût / durée / débouchés) : disponible
    // pour tous les niveaux non-3e (lycéens et bacheliers).
    $message_parent = generer_message_parent($reponses, $profession);

    return [
        'filiere' => $filiere,
        'profession' => $profession,
        'score' => $score,
        'confiance' => $confiance,
        'serie_recommandee' => $serie,
        'reponses' => $reponses_ia,
        'fdr_court' => implode("\n", $roadmap['court']),
        'fdr_moyen' => implode("\n", $roadmap['moyen']),
        'fdr_long' => implode("\n", $roadmap['long']),
        'etablissements' => $etablissements, // conservé pour les non-3e
        'domaine' => $profession['domaine'] ?? $domaine_ambition,
        'source_ia' => $contenu['source'],
        'voies_3e' => $voies_3e,
        'alternatives' => $alternatives,
        'message_parent' => $message_parent,
    ];
}