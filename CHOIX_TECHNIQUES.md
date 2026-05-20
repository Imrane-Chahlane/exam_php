# Choix techniques EventHub Pro

## PDO

PDO est utilise pour toutes les interactions MySQL car il fournit une API stable, portable et compatible avec les exceptions. La connexion est centralisee dans `config/db.php` via `getPDO()`.

## Requetes preparees

Toutes les valeurs venant de l'utilisateur sont envoyees via `prepare()` et `execute()`. Cela evite les injections SQL et rend les filtres AJAX combinables sans concatener de donnees non fiables.

## Filtres dynamiques

`api/events.php` construit deux tableaux : `$where` pour les conditions SQL classiques et `$params` pour les valeurs liees. Les conditions sur les compteurs utilisent `HAVING`, car elles dependent du nombre d'inscriptions actives calcule par `COUNT()`.

## TCPDF

TCPDF a ete choisi car il permet de dessiner directement des formes, tableaux, rectangles, QR Codes et graphiques cote PHP sans JavaScript. Le rapport utilise `Rect`, `Line`, `Cell` et `SetFillColor` pour le graphique en barres.

## capacity_alert_sent

La colonne `events.capacity_alert_sent` evite d'envoyer plusieurs fois l'alerte 80%. Dans `events/register.php`, l'evenement est lu avec `FOR UPDATE`, puis la colonne est mise a jour dans la meme transaction. Ainsi, meme si deux inscriptions arrivent presque en meme temps, une seule reserve l'envoi de l'alerte.

## Gestion des erreurs

Les endpoints retournent toujours du JSON propre. Les exceptions serveur sont loggees avec `error_log()`. Les erreurs d'email sont stockees dans `email_logs` avec le statut `failed`, sans annuler l'inscription.

## AJAX

Le front utilise `fetch()` pour charger les evenements, creer un evenement, inscrire un participant et rafraichir le dashboard. Le dashboard se met a jour toutes les 30 secondes et relance une tentative apres 10 secondes en cas d'erreur.

## Bonus AJAX

Les favoris d'evenements sont stockes cote navigateur avec `localStorage`. Chaque carte a un bouton `Favori`, et l'etat est conserve apres refresh sans requete serveur.

## Limites

Le SMTP doit etre configure manuellement via les constantes ou variables d'environnement `EVENTHUB_SMTP_*`. Sans SMTP local, les inscriptions fonctionnent, les PDF sont generes, mais les envois email sont journalises en echec.

## Bonus MVC

Une structure MVC native a ete ajoutee sans casser les anciennes URLs du MVP :

- `core/Database.php` : singleton PDO.
- `core/Router.php` : routeur minimaliste.
- `core/Controller.php` : classe de base pour vues et JSON.
- `app/Models/` : requetes PDO pour evenements, inscriptions et utilisateurs.
- `app/Controllers/` : logique metier/API/email/PDF.
- `app/Views/` : vues principales et layouts.
- `public/index.php` : front controller MVC.

Les fichiers historiques (`api/events.php`, `events/register.php`, etc.) restent disponibles mais deleguent maintenant aux controleurs MVC. Ce choix conserve la compatibilite XAMPP et le design du MVP tout en montrant la separation des responsabilites.
