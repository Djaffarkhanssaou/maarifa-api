# Maarifa Quiz API

REST API and real-time back end for **Maarifa Quiz**, a Flutter mobile quiz app about the history, culture, geography and institutions of the Comoros.

Built with **Laravel 11** (PHP 8.2), **Laravel Sanctum** for token authentication and **Laravel Reverb** for real-time features (live duels and chat).

## Features

- **Authentication**: register, login, guest access and logout with Sanctum bearer tokens
- **Quiz**: questions by category, daily questions, random questions, saving game results and daily progress
- **Leaderboards**: global, friends, country and seasonal rankings
- **Duels**: find or create a duel, submit answers and end a duel, with live updates over Reverb
- **Social**: friends, user search, conversations and messages (real-time)
- **Progression**: badges, rewards (daily reward, wheel), shop and inventory, academy courses and lessons, tournaments, notifications
- **Admin**: statistics, question management (create, update, delete), user roles and suspension, behind an `admin` middleware

## Architecture

| Part | Where |
|---|---|
| REST routes (about 75, grouped by feature) | `routes/api.php` |
| Real-time channels (`duel.{duelId}`, `conversation.{conversationId}`) | `routes/channels.php` |
| Broadcast events (`DuelAnswerSubmitted`, `DuelFinished`, `MessageSent`) | `app/Events/` |
| Controllers | `app/Http/Controllers/Api/` |
| Database schema (7 migrations) | `database/migrations/` |
| Demo data | `database/seeders/` |

## Getting started

Requirements: PHP 8.2+, Composer, MySQL 8 (or SQLite for local development).

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set your database in `.env`. For a quick local setup with SQLite:

```bash
touch database/database.sqlite
# in .env: DB_CONNECTION=sqlite and DB_DATABASE=/absolute/path/to/database/database.sqlite
```

Create the tables and demo data, then start the API:

```bash
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

Start the WebSocket server for duels and chat in a second terminal:

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

The seeders create an admin account and a few player accounts for local testing only (see `database/seeders/`).

## Authentication

Every route except `/api/auth/register`, `/api/auth/login` and `/api/auth/guest` needs the header:

```
Authorization: Bearer {token}
```

## Mobile client

The Flutter app reads the API address and the Reverb settings from `ApiConfig` in `lib/services/api_service.dart` (`baseUrl`, `pusherKey`, `pusherHost`, `pusherPort`).

## Author

Djaffar Khanssaou, Full Stack & DevOps developer, Dakar.
GitHub: [Djaffarkhanssaou](https://github.com/Djaffarkhanssaou)
