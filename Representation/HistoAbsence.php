<?php
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/JustificatifData.php';
include_once __DIR__ . '/../View/php/utils/verify_connexion.php';

// Connexion à la BDD
$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

// Instanciation de la classe AbsencesData
$absencesData = new AbsencesData($pdo);

// Récupérer les absences de l'utilisateur connecté
$absences = $absencesData->getAbsencesByStudentId($_SESSION['user_id']);

// --- Récupération des filtres depuis l'URL ---
$filterDate   = isset($_GET['filter_date']) && $_GET['filter_date'] !== "" ? $_GET['filter_date'] : null;
$filterStatut = isset($_GET['filter_statut']) && $_GET['filter_statut'] !== "" ? $_GET['filter_statut'] : null;

// --- Filtrage côté PHP ---
if ($filterDate) {
    $absences = array_filter($absences, fn($a) => !empty($a->date_debut) && date('Y-m-d', strtotime($a->date_debut)) === $filterDate);
}
if ($filterStatut) {
    $absences = array_filter($absences, fn($a) => $a->statut === $filterStatut);
}

// --- Pagination ---
$limits = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$totalAbsences = count($absences);
$totalPages = max(1, ceil($totalAbsences / $limits));
$page = max(1, min($page, $totalPages));
$offset = ($page - 1) * $limits;
$absences = array_slice($absences, $offset, $limits);

// --- Vérifier l'existence de justificatifs pour les absences affichées (évite d'interroger la BDD pour toutes les absences)
$justData = new JustificatifData($pdo);
$hasJustif = [];
$idsToCheck = [];
foreach ($absences as $a) {
    $id = is_object($a) ? ($a->id ?? $a->getId()) : ($a['id_absence'] ?? null);
    if ($id !== null) {
        $idsToCheck[] = (int)$id;
    }
}
if (!empty($idsToCheck)) {
    $hasJustif = $justData->hasJustificatifsForAbsences($idsToCheck);
}

// --- Fonction pour générer les URLs de pagination avec filtres ---
function buildPageUrl($page, $filterDate = null, $filterStatut = null) {
    $params = ['page' => $page];
    if ($filterDate) $params['filter_date'] = $filterDate;
    if ($filterStatut) $params['filter_statut'] = $filterStatut;
    return '?' . http_build_query($params);
}

// Appel de la vue
require __DIR__ . '/../View/php/historique.php';
