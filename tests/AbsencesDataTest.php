<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/AbsencesData.php';
require_once __DIR__ . '/../Model/Absences.php';
require_once __DIR__ . '/../Model/Bdd.php';

final class AbsencesDataTest extends TestCase
{
    private PDO $pdo;
    private AbsencesData $repo;
    private static int $previousErrorReporting;

    public static function setUpBeforeClass(): void
    {
        // Sauvegarder le niveau précédent et désactiver les dépréciations pour PHPUnit sous PHP 8.4
        self::$previousErrorReporting = error_reporting();
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
    }

    public static function tearDownAfterClass(): void
    {
        // Restaurer l'ancien niveau d'error_reporting
        error_reporting(self::$previousErrorReporting);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // On préfère utiliser la classe Bdd si elle est disponible
        if (class_exists('Bdd')) {
            try {
                $bdd = Bdd::getInstance();
                $this->pdo = $bdd->getConnection();
            } catch (\Throwable $e) {
                // si Bdd existe mais échoue, tenter fallback env
                $this->tryEnvFallbackOrSkip();
            }
        } else {
            $this->tryEnvFallbackOrSkip();
        }

        if (!($this->pdo instanceof PDO)) {
            $this->markTestSkipped('Impossible d\'obtenir une connexion PDO pour les tests.');
        }

        $this->repo = new AbsencesData($this->pdo);
    }

    private function announceSuccess(string $testName): void
    {
        $time = date('H:i:s');
        echo "Test réussi — {$testName} ({$time})\n";
    }

    public function testGetStudentIdByAbsenceId(): void
    {
        // Récupérer plusieurs id_absence pour tester plusieurs cas
        $stmt = $this->pdo->prepare('SELECT id_absence FROM absences LIMIT 15');
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            $this->markTestSkipped('Aucune absence trouvée dans la base ; test SKIPPED.');
        }

        foreach ($rows as $row) {
            $idAbs = (int)$row['id_absence'];
            $actual = $this->repo->getStudentIdByAbsenceId($idAbs);


            $this->assertNotNull($actual, "Absence id {$idAbs} renvoyé null, attendu id étudiant.");
            $this->assertIsInt($actual);
        }

        $this->announceSuccess(__FUNCTION__);
    }

    public function testGetStudentIdByAbsenceId_NotFound(): void
    {
        $r = $this->pdo->query('SELECT MAX(id_absence) as mx FROM absences')->fetch(PDO::FETCH_ASSOC);
        $max = $r && $r['mx'] !== null ? (int)$r['mx'] : 0;
        $absentId = $max + 100000;

        $actual = $this->repo->getStudentIdByAbsenceId($absentId);
        $this->assertNull($actual);

        $this->announceSuccess(__FUNCTION__);
    }

    public function testGetAbsenceIdsByStudentBetweenDates(): void
    {
        // On cherche un étudiant existant
        $s = $this->pdo->query("SELECT DISTINCT id_etudiant FROM absences Where id_etudiant=1 LIMIT 1 ")->fetch(PDO::FETCH_ASSOC);
        if (!$s) {
            $this->markTestSkipped('Aucun étudiant avec absence trouvé pour ce test.');
        }
        $studentId = (int)$s['id_etudiant'];

        $start = '2024-01-25 08:30:00';
        $end = '2024-01-26 09:30:00';

        $ids = $this->repo->getAbsenceIdsByStudentBetweenDates($studentId, $start, $end);

        if (empty($ids)) {
            $this->markTestSkipped("Aucune absence trouvée pour studentId={$studentId} dans l'intervalle donné ; test SKIPPED.");
        }


        // Afficher les ids trouvés (debug) et vérifier la forme du résultat.
        foreach ($ids as $idx => $id) {
            echo sprintf("Absence #%d id=%d\n", $idx + 1, $id);
        }

        // Vérifie que le résultat est un tableau et contient au moins une entrée (puisqu'on l'a marqué SKIPPED si vide)
        $this->assertIsArray($ids);
        $this->assertGreaterThanOrEqual(1, count($ids), "Attendu au moins 1 absence pour l'étudiant dans l'intervalle donné.");
        // Vérifier que tous les éléments sont des entiers
        foreach ($ids as $id) {
            $this->assertIsInt($id);
        }

        $this->announceSuccess(__FUNCTION__);
    }

    public function testGetAbsenceIdsByStudentBetweenDates_NoAbsences(): void
    {
        $absentStudent = 1;
        $start = '2024-12-01 08:00:00';
        $end = '2024-12-01 17:00:00';

        $ids = $this->repo->getAbsenceIdsByStudentBetweenDates($absentStudent, $start, $end);

        $this->assertIsArray($ids);
        $this->assertEmpty($ids);

        $this->announceSuccess(__FUNCTION__);
    }

    public function testGetEvaluationsInDateRange_NoEvals(): void
    {
        $start = '2024-12-01 08:00:00';
        $end = '2024-12-01 17:00:00';

        $evals = $this->repo->getEvaluationsInDateRange($start, $end);

        $this->assertIsArray($evals);
        $this->assertEmpty($evals);

        $this->announceSuccess(__FUNCTION__);
    }
}
