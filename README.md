# MAARIFA : API Laravel

Comptes, progression, classements, défi du jour, tournois et duels à distance pour l'application Flutter.

**Jouer sur Android :** [télécharger l'application](https://github.com/Djaffarkhanssaou/maarifa-api/tree/telechargement).

## Démarrer

Prérequis : PHP 8.2 ou plus (extensions `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `zip`) et Composer.

```bash
composer install
cp .env.example .env          # si .env n'existe pas
php artisan key:generate      # si APP_KEY est vide
touch database/database.sqlite
php artisan migrate
php artisan db:seed           # affiche une seule fois le mot de passe du compte admin
php artisan serve --host=0.0.0.0 --port=8000
```

La base est SQLite par défaut. Pour MySQL, voir le bloc prévu dans `.env`.

## Organisation

| Dossier | Rôle |
|---|---|
| `config/maarifa.php` | Règles : XP, pièces, récompenses, badges, boutique |
| `app/Services/ProgressionService.php` | Seul endroit où l'XP, les pièces et les badges changent |
| `app/Services/AnswerService.php` | Corrige les réponses et mesure le temps côté serveur |
| `app/Services/DuelService.php` | Cycle de vie d'un duel |
| `app/Services/GameSettings.php` | Réglages modifiés dans l'administration ; ils remplacent ceux de `config/maarifa.php` |
| `app/Services/QuestionCsv.php` | Import et export des questions pour Excel |
| `app/Services/QuestionPicker.php` | Tirage progressif des questions |
| `database/data/questions.json` | Banque de questions, identique à `assets/data/questions.json` de l'application |

Après un ajout dans la banque : `php artisan db:seed --class=QuestionSeeder`. Seules les questions absentes sont ajoutées ; celles modifiées dans l'administration sont gardées.
La bonne réponse est toujours la première option ; l'ordre est mélangé à l'affichage.

## Routes

Toutes les routes demandent `Authorization: Bearer {token}`, sauf l'inscription, la connexion, la banque de questions, `/api/content` et `/api/reports`.

| Méthode | Route | Rôle |
|---|---|---|
| POST | `/api/auth/register`, `/api/auth/login`, `/api/auth/logout` | Session (e-mail facultatif) |
| GET, PATCH, DELETE | `/api/me` | Profil |
| GET | `/api/me/history` | Dernières parties |
| POST | `/api/me/reward`, `/api/me/avatars` | Récompense du jour, achat d'avatar |
| POST | `/api/results` | Résultat d'une partie solo |
| GET | `/api/leaderboard?period=week&space=kids` | Classement |
| GET | `/api/daily?space=kids` | Défi du jour |
| GET, POST | `/api/tournaments`, `/api/tournaments/join` | Tournois |
| GET, POST | `/api/challenges/{code}`, `…/start`, `…/answer` | Jouer un défi ou un tournoi |
| POST | `/api/duels`, `/api/duels/find`, `/api/duels/join` | Entrer dans un duel |
| GET, POST | `/api/duels/{code}`, `…/questions`, `…/answer`, `…/leave` | Jouer un duel |
| GET | `/api/questions/bank` | Banque complète |
| GET | `/api/content` | Réglages, annonces et leçons lus par l'application |
| POST | `/api/reports` | Signaler une question |
| — | `/api/admin/*` | Administration, selon le rôle |

## Espaces

L'espace d'un compte (`kids`, `junior` ou `expert`) est choisi à l'inscription et ne change plus. Une partie, un défi, un duel ou un tournoi d'un autre espace est refusé avec une erreur 403.

## Administration (React)

Le site est servi par Laravel à l'adresse `/admin/` (par exemple `http://127.0.0.1:8000/admin/`). Mot de passe perdu : `php artisan admin:password`.

| Rôle | Accès |
|---|---|
| `admin` | Tout, y compris les réglages, les rôles et le journal |
| `editor` (rédacteur) | Questions, leçons et signalements |
| `moderator` (modérateur) | Joueurs, compétitions et annonces |

- Les droits sont dans `roles` (`config/maarifa.php`). Chaque modification réussie est écrite dans le journal par `AuditMiddleware`.
- Le taux de réussite d'une question vient des duels, défis et tournois, pas des parties solo.
- `admin/src` : code source React ; `public/admin` : site compilé, à ne pas modifier à la main.
- Une question livrée avec l'application se désactive mais ne se supprime pas. Le serveur refuse aussi de vider un jeu (`min_questions` dans `config/maarifa.php`).

```bash
cd admin
npm install
npm run dev     # développement, l'API doit tourner sur le port 8000
npm test
npm run build   # met à jour public/admin
```

## Mise en ligne : Neon et Render

- **Neon** héberge la base PostgreSQL. L'adresse directe et l'adresse `-pooler` conviennent toutes les deux.
- **Render** fabrique l'API depuis le `Dockerfile` ; `render.yaml` décrit le service. Deux secrets à saisir dans Render : `APP_KEY` (`php artisan key:generate --show`) et `DB_URL` (adresse Neon).
- À chaque démarrage, `docker/start.sh` met la base à jour et ajoute les questions livrées manquantes.

Copier la base locale vers Neon : écrire `NEON_URL=postgresql://...` dans `.env`, puis `php artisan db:publish` (extension PHP `pdo_pgsql`). La commande refuse d'écraser une base qui contient déjà des comptes.
À faire avant le premier démarrage sur Render, qui crée sinon son propre compte admin.

## Tests

```bash
php vendor/bin/phpunit
```

## Limites connues

- Les parties solo sont corrigées par le téléphone, car elles marchent hors ligne. Leur score est plafonné, mais il n'est pas infalsifiable. Les duels, défis et tournois sont corrigés par le serveur.
- Les duels interrogent le serveur chaque seconde. C'est simple à héberger ; pour des milliers de duels simultanés, il faudra passer aux WebSockets.
