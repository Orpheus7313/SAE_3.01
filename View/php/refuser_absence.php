<?php
global $bdd;
global $pdo;
session_start();
require_once __DIR__ . '/../../Model/Bdd.php';
require_once __DIR__ . '/../../Model/AbsencesData.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header("Location: historique.php");
    exit();
}

if (!isset($_POST['idAbsence'])) {
    die("ID absence manquant.");
}

$idAbsence = (int)$_POST['idAbsence'];

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$sql = "UPDATE absences SET etat = 'DECLINED' WHERE id_absence = :id";   // <-- TABLE CORRIGÉE
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $idAbsence, PDO::PARAM_INT);
$stmt->execute();

header("Location: justificatif_details.php?id_absence=$idAbsence&status=declined");
exit();