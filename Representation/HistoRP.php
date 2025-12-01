<?php
// session start if not already started
session_start();
global $pdo;

include_once __DIR__ . '/../View/php/utils/verify_connexion.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
require_once __DIR__ . '/../Model/UserData.php';
// get database connection
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();
// object instanciation
$absencesData = new AbsencesData($pdo);
$userData = new UserData($pdo);
// get all students
$allStudents = $userData->getAllStudents();
//get all absences for the responsable
$absences = $absencesData->getAbsencesForResponsable();

// get filters from URL
$filterDate = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== '' ? $_GET['filter_statut'] : null;
$filterStudent = isset($_GET['filter_student']) && $_GET['filter_student'] !== '' ? $_GET['filter_student'] : null;

// Filtrage côté PHP
if ($filterDate) {
    //array_filter to filter absences by date
    $absences = array_filter($absences, function($a) use ($filterDate) {
        if (empty($a['date_debut'])) return false;
        $absenceDate = date('Y-m-d', strtotime($a['date_debut']));
        return $absenceDate === $filterDate;
    });
}

if ($filterStatut) {
    $absences = array_filter($absences, function($a) use ($filterStatut) {
        return (string)($a['status'] ?? '') === (string)$filterStatut;
    });
}

if ($filterStudent) {
    $absences = array_filter($absences, function($a) use ($filterStudent) {
        return (string)($a['id_etudiant'] ?? '') === (string)$filterStudent;
    });
}

// --- GROUPAGE DES ABSENCES PAR JUSTIFICATIF (AVANT PAGINATION) ---
$justData = new JustificatifData($pdo);
$idsToCheckAll = [];
foreach ($absences as $a) {
    $id = $a['id_absence'] ?? null;
    if ($id !== null) $idsToCheckAll[] = (int)$id;
}

$justGroupsAll = [];
if (!empty($idsToCheckAll)) {
    $justGroupsAll = $justData->getJustificatifsRangesForAbsences($idsToCheckAll);
}

$mapAbsToJustAll = [];
$groupByJustAll = [];
foreach ($justGroupsAll as $g) {
    $jid = (int)$g['id_justificatif'];
    $aids = array_map('intval', $g['absence_ids']);
    foreach ($aids as $aid) $mapAbsToJustAll[$aid] = $jid;
    $groupByJustAll[$jid] = $g;
}

$displayAll = [];
$addedJustAll = [];
foreach ($absences as $a) {
    $aid = isset($a['id_absence']) ? (int)$a['id_absence'] : null;
    if ($aid && isset($mapAbsToJustAll[$aid])) {
        $jid = $mapAbsToJustAll[$aid];
        if (isset($addedJustAll[$jid])) continue;
        $g = $groupByJustAll[$jid];
        $firstAid = $g['absence_ids'][0] ?? $aid;
        $displayAll[] = [
            'id_absence' => $firstAid,
            'id_justificatif' => $jid,
            'date_debut' => $g['start_dt'],
            'date_fin' => $g['end_dt'],
            'motif' => $a['motif'] ?? null,
            'commentaire' => $a['commentaire'] ?? null,
            'nom_fichier' => $g['nom_fichier'] ?? null,
            'chemin_fichier' => $g['chemin_fichier'] ?? null,
            'merged' => true,
            'merged_absences' => $g['absence_ids'],
            'prenom' => $a['prenom'] ?? '',
            'nom' => $a['nom'] ?? '',
            'status' => $a['status'] ?? '',
            'est_controle' => $a['est_controle'] ?? false,
        ];
        $addedJustAll[$jid] = true;
    } else {
        $displayAll[] = $a;
    }
}

// trier puis remplacer la liste d'absences par la version agrégée
usort($displayAll, function($x, $y) {
    $a = strtotime($x['date_debut'] ?? '');
    $b = strtotime($y['date_debut'] ?? '');
    return $a <=> $b;
});

$absences = $displayAll;
// --- FIN DU GROUPAGE ---

// pagination limits = 10
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limits;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));

$absences = array_slice($absences, $offset, $limits);

// check for justificatifs for each absence
$justData = new JustificatifData($pdo);
$hasJustif = [];
$idsToCheck = [];
foreach ($absences as $a) {
    $id = $a['id_absence'] ?? null;
    if ($id !== null) {
        $idsToCheck[] = (int)$id;
    }
}

$justGroups = [];
if (!empty($idsToCheck)) {
    // Récupère pour chaque justificatif associé aux absences affichées : id_justificatif, absence_ids[], start_dt, end_dt
    $justGroups = $justData->getJustificatifsRangesForAbsences($idsToCheck);
}

// Construire un mapping absence_id => id_justificatif et groupage par justificatif
$mapAbsToJust = [];
$groupByJust = [];
foreach ($justGroups as $g) {
    $jid = (int)$g['id_justificatif'];
    $aids = array_map('intval', $g['absence_ids']);
    foreach ($aids as $aid) {
        $mapAbsToJust[$aid] = $jid;
    }
    $groupByJust[$jid] = $g;
}

// Construire la liste finale d'affichage : on saute les absences individuelles couvertes par un justificatif
$display = [];
$addedJust = [];
foreach ($absences as $a) {
    $aid = isset($a['id_absence']) ? (int)$a['id_absence'] : null;
    if ($aid && isset($mapAbsToJust[$aid])) {
        $jid = $mapAbsToJust[$aid];
        if (isset($addedJust[$jid])) {
            // déjà ajouté le groupe correspondant
            continue;
        }
        // ajouter une entrée synthétique représentant le groupe justificatif
        $g = $groupByJust[$jid];
        $firstAid = $g['absence_ids'][0] ?? $aid;
        $display[] = [
            'id_absence' => $firstAid,
            'id_justificatif' => $jid,
            'date_debut' => $g['start_dt'],
            'date_fin' => $g['end_dt'],
            'motif' => $a['motif'] ?? null,
            'commentaire' => $a['commentaire'] ?? null,
            'nom_fichier' => $g['nom_fichier'] ?? null,
            'chemin_fichier' => $g['chemin_fichier'] ?? null,
            'merged' => true,
            'merged_absences' => $g['absence_ids'],
            // informations utilisateur pour la vue
            'prenom' => $a['prenom'] ?? '',
            'nom' => $a['nom'] ?? '',
            'status' => $a['status'] ?? '',
            'est_controle' => $a['est_controle'] ?? false
        ];
        $addedJust[$jid] = true;
    } else {
        // absence non couverte, ajouter telle quelle
        $display[] = $a;
    }
}

// Construire $hasJustif attendu par la vue
$hasJustif = [];
foreach ($idsToCheck as $id) {
    $hasJustif[(int)$id] = isset($mapAbsToJust[(int)$id]);
}

// Optionnel : trier $display par date_debut
usort($display, function($x, $y) {
    $a = strtotime($x['date_debut'] ?? '');
    $b = strtotime($y['date_debut'] ?? '');
    return $a <=> $b;
});

$absences = $display;

// Normaliser les entrées : convertir objets en tableaux et s'assurer des clés attendues
foreach ($absences as $i => $entry) {
    $normalized = [];
    if (is_object($entry)) {
        // convertir les propriétés publiques en tableau
        $entry = (array)$entry;
    }
    if (is_array($entry)) {
        $normalized = $entry;
    } else {
        // valeurs inattendues : forcer un tableau minimal
        $normalized = [];
    }

    // champs attendus par la vue
    $normalized['id_absence'] = $normalized['id_absence'] ?? $normalized['id'] ?? null;
    $normalized['id_etudiant'] = $normalized['id_etudiant'] ?? $normalized['id_user'] ?? $normalized['idEtudiant'] ?? null;
    $normalized['prenom'] = $normalized['prenom'] ?? $normalized['prenom_etudiant'] ?? '';
    $normalized['nom'] = $normalized['nom'] ?? $normalized['nom_etudiant'] ?? '';
    $normalized['date_debut'] = $normalized['date_debut'] ?? $normalized['db'] ?? $normalized['dateDebut'] ?? null;
    $normalized['date_fin'] = $normalized['date_fin'] ?? $normalized['df'] ?? null;
    $normalized['motif'] = $normalized['motif'] ?? $normalized['raison'] ?? null;
    $normalized['status'] = $normalized['status'] ?? $normalized['etat'] ?? $normalized['statut'] ?? '';
    $normalized['est_controle'] = $normalized['est_controle'] ?? $normalized['controle'] ?? false;
    $normalized['merged'] = $normalized['merged'] ?? false;
    $normalized['id_justificatif'] = $normalized['id_justificatif'] ?? null;

    $absences[$i] = $normalized;
}

// Fonction pour générer les URLs de pagination avec filtres
function buildPageUrl($page, $filterDate = null, $filterStatut = null, $filterStudent = null) {
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    if ($filterStudent) $params['filter_student'] = $filterStudent;
    return '?' . http_build_query($params);
}
// include RP historique view
require __DIR__ . '/../View/php/historiqueRP.php';
?>