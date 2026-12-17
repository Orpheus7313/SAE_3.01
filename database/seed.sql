-- Données fictives pour la CI : un utilisateur par rôle, un contrôle,
-- une absence et son justificatif.
-- Les mots de passe ne sont pas des hachages valides : personne ne peut
-- se connecter avec ces comptes.

INSERT INTO utilisateurs (id_utilisateur, identifiant, mot_de_passe, nom, prenom, role, email) VALUES
    (1, 'etudiant.ci',    'connexion-impossible', 'Etudiant',    'Camille', 'ETUDIANT',               'etudiant@example.com'),
    (2, 'enseignant.ci',  'connexion-impossible', 'Enseignant',  'Alex',    'ENSEIGNANT',             'enseignant@example.com'),
    (3, 'responsable.ci', 'connexion-impossible', 'Responsable', 'Sacha',   'ENSEIGNANT_RESPONSABLE', 'responsable@example.com'),
    (4, 'secretaire.ci',  'connexion-impossible', 'Secretaire',  'Morgan',  'SECRETAIRE',             'secretaire@example.com');

INSERT INTO matieres (id_matiere, nom) VALUES (1, 'Automatisation');

INSERT INTO cours (id_cours, date_debut, date_fin, type, est_controle, id_matiere, id_enseignant) VALUES
    (1, '2026-01-12 08:30', '2026-01-12 10:00', 'DS', TRUE, 1, 2),
    (2, '2026-01-13 08:30', '2026-01-13 10:00', 'TP', FALSE, 1, 2);

INSERT INTO absences (id_absence, id_etudiant, id_cours, etat) VALUES
    (1, 1, 1, 'EN ATTENTE'),
    (2, 1, 2, 'VALIDEE');

INSERT INTO justificatifs (id_justificatif, date_debut, date_fin, motif, commentaire, etat) VALUES
    (1, '2026-01-12 08:00', '2026-01-12 18:00', 'Maladie', 'Certificat joint', 'EN ATTENTE');

INSERT INTO abs_justif (id_justificatif, id_absence) VALUES (1, 1);
INSERT INTO fichiers (id_justificatif, nom, chemin) VALUES (1, 'certificat.pdf', 'uploads/certificat.pdf');

-- Les identifiants ci-dessus sont fixés à la main : on recale les séquences.
SELECT setval('utilisateurs_id_utilisateur_seq', 4);
SELECT setval('matieres_id_matiere_seq', 1);
SELECT setval('cours_id_cours_seq', 2);
SELECT setval('absences_id_absence_seq', 2);
SELECT setval('justificatifs_id_justificatif_seq', 1);
