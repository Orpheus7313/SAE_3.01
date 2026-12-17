-- Schéma PostgreSQL de l'application de gestion des absences.
-- Repris de l'ancien changelog Liquibase (liquibase/sae-changelog.xml, supprimé
-- le 06/03/2026), complété par les tables rate_limit et login_attempts,
-- déduites des requêtes de RateLimiter.php et loginAttempts.php.
-- À comparer avec un export de la vraie base : pg_dump --schema-only --no-owner

CREATE TYPE role_utilisateur AS ENUM ('ETUDIANT', 'ENSEIGNANT', 'ENSEIGNANT_RESPONSABLE', 'SECRETAIRE');
CREATE TYPE etat AS ENUM ('VALIDEE', 'EN ATTENTE', 'REFUSEE', 'RETOURNEE');
CREATE TYPE cours_type AS ENUM ('TP', 'TD', 'CM', 'BEN', 'DS');

CREATE TABLE utilisateurs (
    id_utilisateur SERIAL PRIMARY KEY,
    identifiant    VARCHAR(50)  NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255) NOT NULL,
    nom            VARCHAR(50),
    prenom         VARCHAR(50),
    role           role_utilisateur NOT NULL,
    email          TEXT,
    CONSTRAINT chk_utilisateurs_email_format
        CHECK (email ~* '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$')
);

CREATE TABLE matieres (
    id_matiere SERIAL PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE cours (
    id_cours      SERIAL PRIMARY KEY,
    date_debut    TIMESTAMP,
    date_fin      TIMESTAMP,
    type          cours_type,
    est_controle  BOOLEAN DEFAULT FALSE,
    id_matiere    INT CONSTRAINT fk_cours_matiere REFERENCES matieres (id_matiere),
    id_enseignant INT CONSTRAINT fk_cours_enseignant REFERENCES utilisateurs (id_utilisateur)
);

CREATE TABLE absences (
    id_absence  SERIAL PRIMARY KEY,
    id_etudiant INT CONSTRAINT fk_absence_user REFERENCES utilisateurs (id_utilisateur),
    id_cours    INT CONSTRAINT fk_absence_cours REFERENCES cours (id_cours),
    etat        etat DEFAULT 'EN ATTENTE',
    CONSTRAINT unique_absence_per_student_course UNIQUE (id_etudiant, id_cours)
);

CREATE TABLE justificatifs (
    id_justificatif SERIAL PRIMARY KEY,
    date_debut      TIMESTAMP,
    date_fin        TIMESTAMP,
    motif           VARCHAR(200),
    commentaire     TEXT,
    etat            etat DEFAULT 'EN ATTENTE'
);

CREATE TABLE abs_justif (
    id_justificatif INT NOT NULL CONSTRAINT fk_absjustif_justificatif REFERENCES justificatifs (id_justificatif),
    id_absence      INT NOT NULL CONSTRAINT fk_absjustif_absence REFERENCES absences (id_absence),
    CONSTRAINT pk_abs_justif PRIMARY KEY (id_justificatif, id_absence)
);

CREATE TABLE fichiers (
    id              SERIAL PRIMARY KEY,
    id_justificatif INT NOT NULL CONSTRAINT fk_fichiers_justificatif REFERENCES justificatifs (id_justificatif),
    nom             VARCHAR(200) NOT NULL UNIQUE,
    chemin          TEXT NOT NULL UNIQUE
);

CREATE TABLE logs (
    id                SERIAL PRIMARY KEY,
    utilisateur_id    INT CONSTRAINT fk_logs_utilisateur REFERENCES utilisateurs (id_utilisateur) ON DELETE SET NULL,
    action            VARCHAR(100) NOT NULL,
    description       VARCHAR(255),
    ip_address        VARCHAR(45),
    utilisateur_agent TEXT,
    cree_le           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rate_limit (
    type          VARCHAR(50)  NOT NULL,
    identifier    VARCHAR(255) NOT NULL,
    attempts      INT    NOT NULL DEFAULT 0,
    first_seen    BIGINT NOT NULL,
    blocked_until BIGINT,
    PRIMARY KEY (type, identifier)
);

CREATE TABLE login_attempts (
    username      VARCHAR(255) PRIMARY KEY,
    ip            VARCHAR(45),
    attempts      INT       NOT NULL DEFAULT 0,
    first_attempt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
