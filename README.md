# EventHub Pro

Projet PHP natif pour XAMPP : gestion d'evenements, inscriptions AJAX, emails PHPMailer, tickets et rapports PDF TCPDF.

## Installation

1. Installer les dependances si le dossier `vendor/` n'est pas present :

```bash
composer require phpmailer/phpmailer tecnickcom/tcpdf
```

2. Creer/importer la base MySQL depuis `database/schema.sql` dans phpMyAdmin.

3. Verifier `config/db.php` :

```php
DB_NAME = eventhub_pro
DB_USER = root
DB_PASS = ''
```

4. Ouvrir le projet :

```text
http://localhost/eventhub-pro/
```

Si le dossier local s'appelle encore `eventhub_mvp`, utilisez temporairement :

```text
http://localhost/my%20php/eventhub_mvp/
```

## SMTP

Configurer les variables d'environnement ou les constantes dans `config/mailer.php` :

- `EVENTHUB_SMTP_HOST`
- `EVENTHUB_SMTP_USERNAME`
- `EVENTHUB_SMTP_PASSWORD`
- `EVENTHUB_SMTP_PORT`
- `EVENTHUB_SMTP_FROM_EMAIL`
- `EVENTHUB_SMTP_FROM_NAME`

Sans SMTP configure, l'inscription reste fonctionnelle et les erreurs d'envoi sont loggees dans `email_logs`.

## Donnees de test

- Organisateur : `orga@ensa.ma`
- Admin : `admin@eventhub.ma`
- Participants : `yassine@example.ma`, `salma@example.ma`, `mehdi@example.ma`, `zineb@example.ma`, `noura@example.ma`
- Mot de passe de test pour les comptes avec hash : `password123`
- Evenement principal : `DevFest Marrakech 2026`, capacite 5.

## Bonus MVC

Le projet contient aussi une structure MVC :

```text
app/
  Controllers/
  Models/
  Views/
core/
public/index.php
```

Les anciennes URLs restent compatibles. Le front controller MVC peut etre ouvert via :

```text
http://localhost/eventhub-pro/public/
```
