Je veux que tu réalises un projet PHP complet nommé EventHub Pro, en respectant strictement le sujet d’examen et le MVP fourni.

CONTEXTE DU PROJET
EventHub Pro est une plateforme intelligente de gestion d’événements professionnels : conférences, hackathons, meetups, workshops.
Le projet doit être développé en PHP natif avec MySQL, PDO, AJAX/Fetch API, PHPMailer et TCPDF ou Dompdf pour la génération PDF.

IMPORTANT
Tu dois partir du MVP fourni dans le fichier MVP Exam.html.
Le design du MVP doit être conservé autant que possible : navbar, hero section, cards événements, dashboard, formulaire de création, modals d’inscription, toast notifications, skeleton loading, etc.
Mais il faut remplacer les données mock et les TODO JavaScript par de vrais appels PHP/AJAX.

OBJECTIF
Créer une application complète et fonctionnelle avec :
1. Gestion des événements.
2. Création d’événement.
3. Recherche et filtres AJAX.
4. Inscription à un événement.
5. Envoi d’email de confirmation avec PHPMailer.
6. Génération d’un ticket PDF avec QR Code.
7. Envoi d’alerte à l’organisateur quand l’événement atteint 80% de capacité.
8. Génération d’un rapport PDF organisateur.
9. Dashboard temps réel avec stats mises à jour automatiquement.
10. Scénario de test documenté dans SCENARIO.md.

STRUCTURE DU PROJET ATTENDUE

Créer cette structure :

eventhub-pro/
│
├── index.php
├── dashboard.php
├── database/
│   └── schema.sql
│
├── config/
│   ├── db.php
│   └── mailer.php
│
├── events/
│   ├── create.php
│   ├── register.php
│   └── unsubscribe.php
│
├── api/
│   ├── events.php
│   └── stats.php
│
├── pdf/
│   ├── ticket.php
│   ├── report.php
│   └── samples/
│       ├── ticket_example.pdf
│       └── report_example.pdf
│
├── mail/
│   ├── SendConfirmation.php
│   ├── AlertMailer.php
│   └── templates/
│       ├── confirmation.html
│       └── alert.html
│
├── assets/
│   ├── js/
│   │   └── app.js
│   ├── css/
│   │   └── style.css
│   └── img/
│       └── logo.png
│
├── logs/
│   └── app.log
│
├── SCENARIO.md
└── CHOIX_TECHNIQUES.md

BASE DE DONNÉES

Créer database/schema.sql complet avec les tables suivantes :

1. users
- id
- full_name
- email
- password nullable
- role enum('participant','organizer','admin')
- created_at

2. categories
- id
- name
- slug
- color

3. events
- id
- title
- description
- event_date
- location
- capacity
- price decimal nullable
- category_id
- organizer_id
- capacity_alert_sent boolean default false
- created_at
- updated_at

4. registrations
- id
- event_id
- user_id
- participant_name
- participant_email
- token unique
- registered_at
- cancelled_at nullable
- status enum('active','cancelled')

5. email_logs
- id
- event_id nullable
- registration_id nullable
- recipient_email
- subject
- status enum('sent','failed')
- error_message nullable
- created_at

CONTRAINTES SQL
- Utiliser InnoDB.
- Ajouter les clés étrangères.
- registrations.event_id référence events.id.
- registrations.user_id référence users.id.
- events.category_id référence categories.id.
- events.organizer_id référence users.id.
- Ajouter un index sur events(event_date, category_id).
- Ajouter un index sur registrations(event_id, status).
- Ajouter un index unique sur registrations(token).

DONNÉES DE TEST
Ajouter au minimum :
- 2 catégories.
- 5 utilisateurs.
- 3 événements.
- quelques inscriptions de test.
Créer un événement spécial :
DevFest Marrakech 2026
capacité : 5
lieu : ENSA Marrakech
catégorie : Tech

CONFIGURATION PDO

Dans config/db.php :
- Créer une connexion PDO propre.
- Utiliser charset utf8mb4.
- Activer PDO::ERRMODE_EXCEPTION.
- Utiliser une fonction getPDO() ou une variable $pdo claire.
- Ne jamais utiliser mysqli.
- Ne jamais concaténer directement les valeurs utilisateur dans SQL.

PARTIE 1 — PDO & DONNÉES

Dans events/create.php :
Créer une fonction createEvent($pdo, $data) sécurisée.
Elle doit :
- Valider les champs obligatoires.
- Utiliser une requête préparée.
- Ne jamais utiliser INSERT INTO events VALUES sans colonnes.
- Retourner un JSON clair :
  { "success": true, "message": "...", "event_id": 1 }
  ou
  { "success": false, "message": "..." }

Ajouter des commentaires inline pour justifier :
- protection contre injection SQL ;
- validation des données ;
- gestion d’erreur avec try/catch ;
- retour JSON utile au front-end.

Dans api/events.php :
Créer une méthode searchEvents() qui accepte des filtres optionnels combinables :
- category
- date_from
- date_to
- available_only
- keyword
- tab : all, upcoming, full

La requête doit être construite dynamiquement avec un tableau $where et un tableau $params.
Aucune injection SQL possible.
Retourner les événements en JSON avec :
- id
- title
- description
- event_date
- location
- capacity
- registrations_count
- remaining_places
- category
- category_color
- is_full
- fill_rate

PARTIE 2 — EMAIL AVEC PHPMailer

Dans config/mailer.php :
Créer une fonction createMailer().
Utiliser PHPMailer.
Prévoir configuration SMTP avec constantes ou variables :
SMTP_HOST
SMTP_USERNAME
SMTP_PASSWORD
SMTP_PORT
SMTP_FROM_EMAIL
SMTP_FROM_NAME

Mettre des valeurs faciles à modifier.

Dans mail/templates/confirmation.html :
Créer un template HTML propre contenant :
- nom du participant
- nom de l’événement
- date
- lieu
- lien de désinscription unique
- message indiquant que le ticket PDF est joint.

Dans mail/SendConfirmation.php :
Créer une fonction sendConfirmationEmail($registrationId).
Elle doit :
- récupérer les données registration + event ;
- générer le ticket PDF via pdf/ticket.php ;
- remplacer les variables du template HTML ;
- envoyer l’email avec PHPMailer ;
- attacher le ticket PDF ;
- logger succès ou erreur dans email_logs ;
- gérer les exceptions proprement.

Dans events/register.php :
Créer l’inscription à un événement.
Fonctionnalités :
- Reçoit POST JSON : event_id, name, email.
- Vérifie que l’événement existe.
- Vérifie que l’événement n’est pas complet.
- Crée ou récupère un utilisateur participant.
- Crée une inscription avec token unique.
- Envoie l’email de confirmation.
- Retourne JSON avec nouveau compteur :
  {
    "success": true,
    "message": "Inscription réussie",
    "event_id": 1,
    "registrations_count": 4,
    "capacity": 5,
    "fill_rate": 80,
    "is_full": false
  }

Détection 80% :
Après chaque inscription, calculer le taux de remplissage.
Si fill_rate >= 80 et capacity_alert_sent = false :
- générer le rapport PDF avec pdf/report.php ;
- envoyer l’email organisateur via sendCapacityAlert() ;
- mettre events.capacity_alert_sent = true.

Question de conception :
Pour éviter l’envoi plusieurs fois du même email d’alerte, utiliser la colonne events.capacity_alert_sent.
Commenter ce choix directement dans le code.

Dans mail/AlertMailer.php :
Créer sendCapacityAlert($eventId).
Elle doit :
- récupérer l’événement et l’organisateur ;
- générer le rapport PDF ;
- envoyer un email HTML ;
- attacher le PDF ;
- logger dans email_logs.

PARTIE 3 — PDF

Utiliser TCPDF de préférence.
Ajouter un commentaire en haut des fichiers PDF expliquant :
“Choix de TCPDF car il permet de dessiner directement des formes, tableaux, rectangles et graphiques côté PHP sans JavaScript, ce qui est demandé pour le graphique en barres.”

Dans pdf/ticket.php :
Créer une fonction generateTicketPdf($registrationId, $outputMode = 'F').
Le ticket doit contenir :
- logo EventHub Pro depuis assets/img/logo.png si disponible ;
- titre “Ticket d’inscription” ;
- nom de l’événement ;
- date ;
- lieu ;
- nom et email participant ;
- QR Code unique contenant : eventId|userId|token ;
- couleur dynamique selon catégorie ;
- filigrane ou bandeau visuel ;
- possibilité de télécharger directement si appelé via URL :
  pdf/ticket.php?registration_id=1&download=1
- possibilité de retourner un chemin de fichier pour l’attacher par email.

Dans pdf/report.php :
Créer generateReportPdf($eventId, $outputMode = 'F').
Le rapport doit être multi-pages :
Page 1 :
- résumé exécutif ;
- nom événement ;
- date ;
- capacité ;
- nombre inscrits ;
- taux de remplissage ;
- revenus si price > 0.

Page 2 :
- tableau paginé des inscrits ;
- colonnes : nom, email, date inscription, statut ;
- tri par nom.

Page 3 :
- graphique en barres des inscriptions par jour.
Important : le graphique doit être dessiné en PHP pur avec TCPDF :
Rect, Line, Cell, SetFillColor, etc.
Ne pas utiliser image externe ni JavaScript.

Ajouter :
- numéro de page ;
- pied de page avec date de génération.

PARTIE 4 — AJAX / FETCH

Créer assets/js/app.js à partir du JS du MVP.
Remplacer les MOCK DATA par de vrais fetch.

Fonctions obligatoires :

1. loadEvents(filters = {})
- Appelle api/events.php avec URLSearchParams.
- Gère loading state avec skeleton.
- Gère erreurs réseau.
- Gère “aucun événement trouvé”.
- Rend les cartes comme dans le MVP.
- Utilise les champs JSON de l’API.

2. registerToEvent(eventId)
- Ouvre le modal d’inscription.
- Envoie POST JSON vers events/register.php.
- Met à jour le compteur sans reload.
- Désactive le bouton si complet.
- Affiche un toast succès ou erreur.

3. Recherche avec debounce
- Délai 400ms.
- Recherche live via keyword.
- Combine recherche + catégorie + places disponibles + tab.

4. submitCreate()
- Envoie POST vers events/create.php.
- Affiche toast succès/erreur.
- Recharge la liste des événements.
- Réinitialise le formulaire.

Dashboard :
Créer dashboard.php accessible aux organisateurs.
Pour simplifier l’examen, mettre une simulation de session :
$_SESSION['role'] = 'organizer'
ou prévoir un contrôle simple.
Le dashboard doit utiliser le design du MVP.

Créer api/stats.php.
Retour JSON :
{
  "success": true,
  "total_registrations": 25,
  "new_registrations_24h": 4,
  "average_fill_rate": 62,
  "alerts_80": 2,
  "top_events": [
    {
      "id": 1,
      "title": "DevFest Marrakech 2026",
      "capacity": 5,
      "registrations_count": 4,
      "fill_rate": 80,
      "is_full": false
    }
  ]
}

Dans app.js :
- fetchStats() toutes les 30 secondes.
- Si API erreur, afficher message et réessayer après 10 secondes.
- Si un événement passe à 100% entre deux updates, afficher toast.
- Animer changement de valeur via JS ou CSS transition.

BONUS AJAX
Ajouter une fonctionnalité bonus utile :
“Favoris événements côté utilisateur avec localStorage”.
Chaque carte événement aura un bouton “★ Favori”.
Le favori est sauvegardé en localStorage et affiché sans rechargement.
Ajouter un commentaire dans le code expliquant que c’est le bonus AJAX créatif.

PARTIE 5 — SCÉNARIO COMPLET

Créer SCENARIO.md avec le scénario suivant :

# Scénario de test EventHub Pro

1. Un organisateur crée “DevFest Marrakech 2026” avec capacité 5.
Résultat attendu : événement créé en base de données.

2. Quatre utilisateurs s’inscrivent un par un.
Résultat attendu : quatre inscriptions actives, quatre emails de confirmation envoyés, compteur mis à jour.

3. Le quatrième inscrit déclenche le seuil 80%.
Résultat attendu : email d’alerte organisateur envoyé avec rapport PDF joint.

4. Le cinquième utilisateur s’inscrit.
Résultat attendu : événement complet, bouton inscription désactivé en temps réel.

5. Organisateur télécharge le rapport PDF.
Résultat attendu : PDF multi-pages généré avec graphique.

6. Un inscrit utilise son lien de désinscription.
Résultat attendu : inscription annulée, place libérée, interface mise à jour.

Créer aussi CHOIX_TECHNIQUES.md :
Inclure :
- pourquoi PDO ;
- pourquoi TCPDF ;
- pourquoi capacity_alert_sent ;
- stratégie des filtres dynamiques ;
- gestion des erreurs ;
- explication du bonus AJAX.

DÉSINSCRIPTION

Créer events/unsubscribe.php.
Fonctionnement :
- Reçoit token dans l’URL : unsubscribe.php?token=...
- Vérifie le token.
- Met status = 'cancelled' et cancelled_at = NOW().
- Ne supprime pas la ligne.
- Affiche une page simple : désinscription réussie ou lien invalide.
- Cette désinscription doit libérer une place dans les compteurs.

SÉCURITÉ ET QUALITÉ

Respecter :
- Toutes les requêtes avec PDO préparé.
- Aucun SQL concaténé avec données utilisateur.
- JSON propre pour toutes les API.
- try/catch partout où nécessaire.
- Logs email dans email_logs.
- Messages d’erreur utilisateur propres.
- Code lisible avec fonctions courtes.
- Commentaires utiles, surtout pour les choix techniques demandés.
- Ne pas utiliser die() brutal sauf cas très simple de configuration.
- Ne pas casser le design du MVP.

FICHIERS À FOURNIR

Tu dois générer le contenu complet de tous les fichiers nécessaires :
- index.php
- dashboard.php
- database/schema.sql
- config/db.php
- config/mailer.php
- events/create.php
- events/register.php
- events/unsubscribe.php
- api/events.php
- api/stats.php
- pdf/ticket.php
- pdf/report.php
- mail/SendConfirmation.php
- mail/AlertMailer.php
- mail/templates/confirmation.html
- mail/templates/alert.html
- assets/js/app.js
- assets/css/style.css
- SCENARIO.md
- CHOIX_TECHNIQUES.md

CONTRAINTES DE SORTIE

Donne-moi un projet prêt à copier dans XAMPP htdocs.
La base de données doit être importable dans phpMyAdmin.
Le projet doit fonctionner avec :
http://localhost/eventhub-pro/

Utilise comme nom de base de données :
eventhub_pro

Utilisateur MySQL :
root

Mot de passe :
vide

N’utilise pas Composer si possible, sauf si nécessaire.
Si TCPDF ou PHPMailer nécessitent Composer, explique exactement la commande :
composer require tecnickcom/tcpdf phpmailer/phpmailer

Mais écris le code de manière claire pour XAMPP.

IMPORTANT FINAL
Ne donne pas seulement des explications.
Génère réellement les fichiers complets, avec leur contenu.
Présente chaque fichier dans un bloc séparé avec son chemin exact.