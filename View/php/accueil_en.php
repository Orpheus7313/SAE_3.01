<?php
include_once __DIR__ . '/../../Representation/utils/verify_connexion.php';
$role = $_SESSION['role'] ?? null;
$prenom = $_SESSION['prenom'] ?? null;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal</title>
    <link rel="stylesheet" href="/View/css/global.css">
    <style>
        .reglement-text ul li {
            padding: 6px 0;
        }
    </style>
</head>
<header class="header">
    <div class="header-wrapper">
        <!-- lien relatif vers la page d'accueil (depuis View/php) et image depuis le dossier images à la racine -->
        <a href="/View/php/accueil.php" class="logo-section">
            <img src="../../images/UPHF_logo.png" alt="logo UPHF">
        </a>

        <div class="nav-wrapper">
            <nav class="nav-tabs">
                <ul>
                    <?php if ($role === 'ENSEIGNANT_RESPONSABLE'): ?>
                        <li><a href="../../../View/php/accueil.php" class="nav-tab">Home</a></li>
                        <li><a href="../../../Representation/TraiterJustif.php" class="nav-tab">Justification treatments</a></li>
                        <li><a href="../../../Representation/HistoRP.php" class="nav-tab">History of decisions</a></li>
                        <li><a href="../../../Representation/EvalStats.php" class="nav-tab">Evaluation statistics</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'ETUDIANT'): ?>
                        <li><a href="../../../View/php/accueil.php" class="nav-tab">Home</a></li>
                        <li><a href="../../../Representation/depot.php" class="nav-tab">Supporting documentation</a></li>
                        <!-- lien relatif vers Representation (depuis View/php) -->
                        <li><a href="../../../Representation/HistoAbsence.php" class="nav-tab">Absence history</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'ENSEIGNANT'): ?>
                        <li><a href="../../../View/php/accueil.php" class="nav-tab">Home</a></li>
                        <li><a href="../../../Representation/HistoRP.php" class="nav-tab">Absence history</a></li>
                    <?php endif; ?>
                    <?php if ($role === 'SECRETAIRE'): ?>
                        <li><a href="../../../View/php/accueil.php" class="nav-tab">Home</a></li>
                        <li><a href="../../../View/php/depotSec.php" class="nav-tab">Submitting absences</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>

        <div class="user-info">
            <?php if ($prenom): ?>
                <span><?= htmlspecialchars($prenom) ?></span>
            <?php endif; ?>


            <!-- action de déconnexion relative depuis View/php -->
            <form action="../../Representation/logOut.php" method="POST" style="display:inline;">

                <button type="submit" class="btn-secondary_log" value="logout" name="btn">Logout</button>
            </form>
        </div>
    </div>
</header>

<body>
<script src="../js/activePage.js"></script>

<div class="switch-toggle">
    <span class="lang-label">FR</span>
    <label class="switch">
        <input type="checkbox" id="langueSwitch">
        <span class="slider round"></span>
    </label>
    <span id="lang-label">EN</span>
</div>

<style>
    .switch-toggle{
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 10px;
        font-weight: bold;
        font-size: 14px;
    }
    .switch{
        position: relative;
        display: inline-block;
        width: 50px;
        height: 24px;
        margin-right: 10px;
    }
    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: #ccc;
        transition: .4s;
        border-radius : 24px;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .4s;
        border-radius : 50%;
    }
    input:checked + .slider {
        background-color: #2196F3;
    }
    input:checked + .slider:before {
        transform: translateX(26px);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const langueSwitch = document.getElementById('langueSwitch');
        if (!langueSwitch) return;

        const currentURL = window.location.pathname;

        if(currentURL.includes('accueil_en.php')){
            langueSwitch.checked = true;
        }

        langueSwitch.addEventListener('change', () => {
            if(langueSwitch.checked){
                window.location.href = '/View/php/accueil_en.php';
            } else {
                window.location.href = '/View/php/accueil.php';
            }
        })
    });
</script>

<main class="main-content">
    <h1 class="welcome-title">Welcome <?php echo htmlspecialchars($_SESSION['prenom'] ?? '') ?> on your homepage</h1>
    <section class="reglement-section">
        <h2 class="reglement-title">Reminder of the regulation concerning attendance and absences:</h2>
        <div class="reglement-text">
            <p>
                <strong>Article 22 : Obligation of attendance</strong> <br>
                The presence of students at all forms of activities mentioned in the schedule is
                compulsory, including optional courses for which students have enrolled, except
                derogation granted by the UPHF authorities (Support Plan for Students with Disabilities, high-level athletes...).
            </p>

            <p>
                <strong> Article 23 : Justification of absences </strong><br>
                The student absent from one or more sessions must provide proof upon his return and at the latest
                within 48 working hours. In case of prolonged absence, that is to say longer than two working days,
                the student informs the administration of his department. <br>
                In case of prolonged absence exceeding one week and without information from the student,
                this one may be considered as resigning. <br>
                Case of apprentices: the apprentices (under an apprenticeship or professionalization contract), the
                vocational training interns or students in continuing education are subject to
                rules mentioned above.
            </p>

            <p>
                <strong> Article 24 : Excused absence </strong><br>
                Administrative summonses (driver's license, court summons, etc.), medical certificates
                specifying the duration of the necessary absence
                are valid reasons for a student's absence. <br>
                Other justifications for absence are assessed by the head of department or their director of
                studies. If the justification is considered acceptable, the absence will be classified as “excused.” If
                the absence is not justified within the specified time frame, or if the justification is deemed unacceptable, the absence
                will be classified as “unexcused.” <br>
                The IUT's Knowledge and Skills Assessment Procedures (MCCC) specify the treatment of
                “excused” and “unexcused” absences (counting on the semester report card, consequences in
                terms of grading, possibility of make-up exams, etc.).
            </p>

            <p><strong>The following are considered valid reasons for absence:</strong></p>
            <ul>
                <li>Illness or maternity leave with original medical certificate;</li>
                <li>Death of spouse, parent, grandparent, brother, or sister, with official documentation;
                </li>
                <li>Preparation day for defense and citizenship upon presentation of the summons;</li>
                <li>Summons to driving license tests;</li>
                <li>Administrative obligations with summons.</li>
            </ul>

            <p>
                The assessment of the validity of other reasons for absence is the sole responsibility of the chair of the
                jury.
            </p>

            <p><strong>Scholarship students:</strong><br>
                The university is required to inform the CROUS in the event of poor attendance by scholarship students (Art.
                D821-1 of the Education Code:
                if the student does not meet the general conditions of attendance and academic performance to which
                their right to a scholarship is subject,
                they are required to repay any sums unduly received).
            </p>

            <p><strong>Exemption from attendance:</strong><br>
                Exemptions from attendance requirements may be granted based on the student's personal situation, within the
                framework of an educational contract.
                Students should inform their academic advisor in order to make the necessary arrangements
                (see situation...).
            </p>

            <p><strong> See the complete rules:  </strong> <br>
                <a href="../../RI_IUT.pdf" download>Download the PDF</a>
            </p>

        </div>
    </section>
</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>