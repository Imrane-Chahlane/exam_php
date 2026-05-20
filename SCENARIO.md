# Scenario de test EventHub Pro

## 1. Creation de DevFest Marrakech 2026

Action : un organisateur ouvre `index.php`, onglet `Creer`, puis cree `DevFest Marrakech 2026` avec une capacite de 5 places.

Resultat attendu : l'evenement est insere dans `events`, relie a la categorie `Tech` et a l'organisateur `orga@ensa.ma`.

## 2. Quatre utilisateurs s'inscrivent

Action : quatre participants s'inscrivent un par un depuis la carte de l'evenement.

Resultat attendu : quatre lignes `registrations` actives sont creees, quatre tickets PDF sont generes, quatre tentatives d'email de confirmation sont loggees dans `email_logs`, et le compteur de la carte se met a jour sans rechargement.

## 3. Le quatrieme inscrit declenche le seuil 80%

Action : quand le compteur passe a 4/5, le taux de remplissage atteint 80%.

Resultat attendu : `events.capacity_alert_sent` passe a `1`, un rapport PDF organisateur est genere, une tentative d'email d'alerte est loggee avec le rapport en piece jointe.

## 4. Le cinquieme utilisateur s'inscrit

Action : un cinquieme participant s'inscrit.

Resultat attendu : l'evenement passe a 5/5, `is_full` vaut `true`, le bouton d'inscription est desactive dans l'interface.

## 5. Telechargement du rapport PDF

Action : l'organisateur clique sur le lien PDF dans le top dashboard ou ouvre `pdf/report.php?event_id=1&download=1`.

Resultat attendu : un PDF multi-pages est telecharge avec resume executif, tableau des inscrits et graphique en barres dessine en PHP/TCPDF.

## 6. Desinscription via token

Action : un participant ouvre le lien `events/unsubscribe.php?token=...` recu dans l'email.

Resultat attendu : la ligne d'inscription reste en base mais passe a `status = cancelled`, `cancelled_at` est rempli, et la place est liberee dans les compteurs.
