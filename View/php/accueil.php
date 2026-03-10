<?php
include_once __DIR__ . '/../../Representation/utils/verify_connexion.php';
?>

<body>
<script src="/View/js/activePage.js"></script>

<?php include_once(__DIR__ . '/components/header.php') ?>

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

        // Détection de la langue
        const currentURL = window.location.pathname;
        if(currentURL.includes('/View/php/accueil_en.php')){
            langueSwitch.checked = true; // English site
        } else {
            langueSwitch.checked = false; // French site
        }

        langueSwitch.addEventListener('change', () => {
            if(langueSwitch.checked){
                // Switch to English version
                window.location.href = '/View/php/accueil_en.php';
            } else {
                // Switch to French version
                window.location.href = '/View/php/accueil.php';
            }
        })
    });
</script>

<main class="main-content">
    <h1 class="welcome-title">Bienvenue <?php echo htmlspecialchars($_SESSION['prenom'] ?? '') ?> sur votre page d'accueil</h1>
    <section class="reglement-section">
        <h2 class="reglement-title">Rappel du règlement concernant l'assiduité et les absences :</h2>
        <div class="reglement-text">
            <p>
                <strong>Article 22 : Obligation d'assiduité</strong> <br>
                La présence des étudiants à toutes les formes d’activités mentionnées à l’emploi du temps est
                obligatoire, y compris les enseignements optionnels auxquels les étudiants se sont inscrits, sauf
                dérogation accordée par les instances de l’UPHF (Plan Accompagnement de l’Etudiant en situation de Handicap, sportif de haut-niveau…).
            </p>

            <p>
                <strong> Article 23 : Justification des absences </strong><br>
                L’étudiant absent à une ou plusieurs séances doit apporter un justificatif à son retour et au plus tard
                dans les 48 heures ouvrées. En cas d’absence prolongée, c’est-à-dire supérieure à deux jours ouvrés,
                l’étudiant informe l’administration de son département. <br>
                En cas d’absence prolongée supérieure à une semaine et sans information de la part de l’étudiant,
                celui-ci pourra être considéré comme démissionnaire. <br>
                Cas des alternants : les alternants (sous contrat d’apprentissage ou de professionnalisation), les
                stagiaires de la formation professionnelle ou les étudiants en formation continue sont soumis aux
                règles mentionnées ci-dessus.
            </p>

            <p>
                <strong> Article 24 : Absence excusée </strong><br>
                Les convocations administratives (permis de conduire, convocations judiciaires, etc..), les certificats
                médicaux (arrêt maladie ou de travail pour les étudiants alternants) précisant la durée de nécessité
                d’absence sont des justifications excusant l’absence de l’étudiant. <br>
                Les autres justifications d’absence sont appréciées par le chef de département ou son directeur des
                études. Si la justification est considérée comme recevable l’absence sera qualifiée « excusée ». Si
                l’absence n’est pas justifiée dans les délais impartis, ou si la justification est jugée irrecevable, l’absence
                sera qualifiée « non excusée ». <br>
                Les Modalités de Contrôle des Connaissances et Compétences (MCCC) de l’IUT précise le traitement
                des absences « excusées » et « non excusées » (décompte sur le bulletin semestriel, conséquences en
                termes de notation, de possibilité de rattrapages…).
            </p>

            <p><strong>Sont considérés comme motifs valables d’absences les cas suivants :</strong></p>
            <ul>
                <li>Maladie ou maternité avec certificat médical original ;</li>
                <li>Décès du conjoint, d’un parent, d’un grand-parent, d’un frère ou d’une sœur, avec acte officiel ;
                </li>
                <li>Journée de préparation à la défense et à la citoyenneté sur présentation de la convocation ;</li>
                <li>Convocation aux épreuves du permis de conduire ;</li>
                <li>Obligations administratives avec convocation.</li>
            </ul>

            <p>
                L’appréciation de la validité des autres motifs d’absence relève de la seule compétence du président du
                jury.
            </p>

            <p><strong>Étudiants boursiers :</strong><br>
                L’université est tenue d’informer le CROUS en cas de défaut d’assiduité des étudiants boursiers (art
                D821-1 du code de l’éducation :
                si l’étudiant ne remplit pas les conditions générales de scolarité et d’assiduité auxquelles est
                subordonné son droit à bourse,
                il est tenu au reversement des sommes indûment perçues).
            </p>

            <p><strong>Dispense d’assiduité :</strong><br>
                Des dispenses d’assiduité peuvent être décidées au vu de la situation personnelle de l’étudiant, dans le
                cadre d’un contrat pédagogique.
                Il convient de se faire connaître de son directeur d’études afin de mettre en place des aménagements
                demandés (voir situation...).
            </p>

            <p><strong> Voir le règlement complet : </strong> <br>
                <a href="../../RI_IUT.pdf" download>Télécharger le PDF</a>
            </p>

        </div>
    </section>
</main>

<?php include_once(__DIR__ . '/components/footer.php') ?>

</body>
</html>