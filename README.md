# Maarifa Quiz — Backend Laravel

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### Base de données (MySQL en production, SQLite pour dev)

```bash
# SQLite rapide pour développement
touch database/database.sqlite
# Dans .env : DB_CONNECTION=sqlite, DB_DATABASE=/chemin/absolu/database/database.sqlite

# MySQL en production
# Dans .env : renseigne DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan migrate --seed
```

### Lancer le serveur API

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

---

## Temps réel (duels + messagerie instantanée)

Maarifa Quiz utilise **Laravel Reverb** pour les duels en direct et la messagerie en temps réel.

### Installer Reverb

```bash
composer require laravel/reverb
php artisan reverb:install
```

### Configurer .env

```
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=maarifa_app
REVERB_APP_KEY=maarifa_key
REVERB_APP_SECRET=maarifa_secret
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=http
```

### Lancer Reverb (dans un terminal séparé)

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

### Côté Flutter

Dans `lib/services/api_service.dart`, mettre à jour `ApiConfig` :

```dart
static String baseUrl       = 'http://192.168.x.x:8000/api'; // IP du serveur
static String pusherKey     = 'maarifa_key';   // = REVERB_APP_KEY
static String pusherHost    = '192.168.x.x';   // = IP du serveur
static int    pusherPort    = 8080;             // = REVERB_PORT
static bool   pusherUseTLS  = false;            // true en HTTPS
```

---

## Comptes par défaut (après --seed)

| Email | Mot de passe | Rôle |
|---|---|---|
| admin@maarifa-quiz.com | Admin@maarifa2025 | admin |
| madi@maarifa.com | password123 | user |
| ahmed@maarifa.com | password123 | user |
| fatima@maarifa.com | password123 | user |

---

## Architecture

- **API REST** : `routes/api.php` — 77 routes
- **Temps réel** : `routes/channels.php` — canaux Reverb
- **Events** : `app/Events/` — DuelAnswerSubmitted, DuelFinished, MessageSent
- **Migrations** : 7 tables (users, questions, categories, conversations, messages, notifications, tournaments...)
