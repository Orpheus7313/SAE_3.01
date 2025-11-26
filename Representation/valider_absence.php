<?php
global $bdd;
global $pdo;
session_start();
require_once __DIR__ . '/../Model/Bdd.php';
var_dump($_SESSION);
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ENSEIGNANT_RESPONSABLE') {
    header("Location: /../..Representation/HistoAbsence.php");
    exit();
}

if (!isset($_POST['idAbsence'])) {
    die("ID absence manquant.");
}

$idAbsence = (int)$_POST['idAbsence'];

$bdd = Bdd::getInstance();
$pdo = $bdd->getConnection();

$sql = "UPDATE absences SET etat = 'VALIDATE' WHERE id_absence = :id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $idAbsence, PDO::PARAM_INT);
$stmt->execute();
require (__DIR__."/HistoRP.php");
//header("Location: justificatif_details.php?id_absence=$idAbsence&status=validated");
exit();
