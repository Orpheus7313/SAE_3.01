# SAE S3.01 🗿 <br> 
# Création d'une application web <br> 

## Gestion des absences 
Lapplication permettant de gérer les absences des étudiants.
Elle permet d’enregistrer les absences, d’ajouter des justificatifs et les consulter du côté élève.
Les responsables pédagogiques peuvent gérer les absences et justificatifs en les consultant, les acceptant ou les refusant. 

## Fonctionnalités
<li> Ajouter un justificatif lié à une absence (date, motif, commentaire, pièce jointe) </li>
<li> Consulter les absences (historique) </li>
<li> Valider, refuser ou demander plus d'informations sur les justificatifs des absences </li>
<li> Envoi de mail de notification (récapitulatif du justificatif, notification de validation/refus) [PHPMailer] </li>

## Outils utilisées

<li> Langage : PHP, HTML/CSS, Liquibase </li>
<li> Versioning : GitHub</li>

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
