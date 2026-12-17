# SAE S3.01 🗿 <br> 
# Création d'une application web <br> 

## Gestion des absences 
L'application permettant de gérer les absences des étudiants.
Elle permet d’enregistrer les absences, d’ajouter des justificatifs et les consulter du côté élève.
Les responsables pédagogiques peuvent gérer les absences et justificatifs en les consultant, les acceptant ou les refusant. 

## Fonctionnalités
Ajouter un justificatif lié à une absence (date, motif, commentaire, pièce jointe) <br>
Consulter les absences (historique) <br>
Valider, refuser ou demander plus d'informations sur les justificatifs des absences <br>
Envoi de mail de notification (récapitulatif du justificatif, notification de validation/refus) [PHPMailer] <br>

## Outils utilisées

Langage : PHP, HTML/CSS, Liquibase, JavaScript <br>
Versioning : GitHub

## Installation 

Cloner le projet : 
```bash
https://github.com/Orpheus7313/SAE_3.01.git
```

Installer le docker utilisé : 
```bash
sudo docker run -v $PWD:/app/public -p 80:80 -p 443:443 -p 443:443/udp --tty frankensql
````

Installer les dépendances utilisés : 
```bash
composer install
```


## Droits 
Ce projet à été réalisé dans le cadre d'un projet universitaire 2025-2026 en BUT2 Informatique. Tout droit réservés à l'Université Polytechnique des Hauts-de-France, IUT de Maubeuge.


<p style="text-align: center;">Groupe : <b>LECOMTE Antoine</b>, <b>COUSIN Erin</b>, <b>MARECAILLE-HENAUT Mattieu</b>, <b>FEDYSHCHEV Artem</b>, <b>GUYOT Erwann</b>.</p>

## Intégration continue

À chaque pull request et à chaque fusion sur `main`, GitHub Actions lance cinq jobs (`.github/workflows/ci.yml`) :

| Job | Ce qu'il vérifie |
|---|---|
| Syntaxe PHP | Aucun fichier PHP ne contient d'erreur de syntaxe (`php -l`). |
| Outillage Composer | `composer.json` et `composer.lock` sont cohérents, les dépendances s'installent, `vendor/` n'est pas commité. |
| Analyse statique (PHPStan) | Aucune nouvelle erreur au niveau 1. Les erreurs déjà présentes sont listées dans `phpstan-baseline.neon`. |
| Base de données | La base PostgreSQL se crée à partir de `database/schema.sql` et `database/seed.sql`. |
| Tests de fumée | Le site démarre et chaque page principale répond avec le bon code, sans erreur PHP affichée (`tests/smoke.sh`). |

La branche `main` est protégée : une pull request doit être relue par un coéquipier et tous les jobs doivent être verts.

