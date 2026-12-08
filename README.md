# Classifieds Board

A classifieds marketplace (think OLX / Avito) built with **Laravel 13**: users post adverts with photos and category-specific fields, moderators approve them, buyers search with **Elasticsearch** and message sellers directly. Everything the website does is also available through a documented **REST API** for a mobile app.

![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Elasticsearch](https://img.shields.io/badge/Elasticsearch-8-005571?logo=elasticsearch&logoColor=white)
![Tests](https://img.shields.io/badge/tests-206%20passing-2ea44f)

![Adverts with search filters and a banner](docs/screenshots/adverts.png)

## Highlights

- **Full advert lifecycle**: draft → moderation → active → closed, with reject reasons and automatic expiry by a scheduled command
- **Dynamic attributes per category**: a car category asks for mileage and year, a flat asks for rooms; values are validated and searchable
- **Elasticsearch search**: full-text, filter by category tree, region tree, price range and attribute values, sort by price; the index stays in sync through events and queued jobs
- **Two front doors**: a Blade website (Breeze + Tailwind + Alpine) and a token-based REST API (Sanctum) with an OpenAPI / Swagger setup
- **Messaging**: buyers start a dialog from an advert and chat with the seller
- **Paid-style banners**: users create banners, moderators approve them, clicks are tracked
- **Support tickets** between users and admins
- **Favorites, static pages, breadcrumbs** and notifications (mail, database and SMS)
- **Social login** with Google, GitHub and Facebook (Socialite), plus **phone verification by SMS code**
- **206 feature tests** (Pest) covering web, API, policies, commands and notifications

## Screenshots

| Search across a category tree | Advert with category-specific fields |
|---|---|
| ![Filter by the parent category "Transport", sorted by price](docs/screenshots/filter.png) | ![Advert page with photos, price and attributes](docs/screenshots/advert.png) |
| **Buyer ↔ seller chat** | **Moderation queue** |
| ![Conversation between a buyer and a seller](docs/screenshots/chat.png) | ![Moderator approves or rejects adverts](docs/screenshots/moderation.png) |
| **Seller's cabinet** | **Category tree (moderator)** |
| ![The seller's own adverts with statuses](docs/screenshots/my-adverts.png) | ![Categories with parents](docs/screenshots/categories.png) |
| **User management (admin)** | **Dark mode** |
| ![Admin filters, suspends and edits users](docs/screenshots/users.png) | ![The adverts page in dark mode](docs/screenshots/adverts-dark.png) |

Selecting the parent category *Transport* also finds adverts from *Yengil avtomobillar*, because the search index stores every ancestor of the advert's category.

## Roles

| Role | Can do |
|---|---|
| **User** | Post and edit adverts, upload photos, fill attributes, send to moderation, chat with sellers, save favorites, create banners, open tickets |
| **Moderator** | Approve or reject adverts and banners, manage categories, answer tickets, edit static pages |
| **Admin** | Everything above, plus users (activate / suspend) and regions |

Access is enforced with middleware and policies (`AdvertPolicy`, `BannerPolicy`, `DialogPolicy`, `PhotoPolicy`, `TicketPolicy`), so a user can never touch someone else's advert, photo or conversation through the website or the API.

## How search stays in sync

```mermaid
flowchart LR
    A[Advert saved / moderated / closed] --> E[AdvertWasChanged event]
    E --> L[ReindexAdvertListener]
    L --> Q[(Queue)]
    Q --> J[ReindexAdvertJob]
    J --> ES[(Elasticsearch)]
    S[Search page / API] --> ES
```

Only active adverts are indexed. Categories and regions are trees, so an advert in *Cars › Sedans* in *Tashkent › Chilanzar* is also found when searching the parent category or region.

## Tech stack

| Area | Tools |
|---|---|
| Backend | PHP 8.3+, Laravel 13, Eloquent, events & queued jobs, scheduler |
| Search | Elasticsearch 8 (official PHP client) |
| API | Laravel Sanctum, API Resources, L5-Swagger (OpenAPI) |
| Auth | Laravel Breeze, Socialite (Google, GitHub, Facebook), SMS phone verification |
| Frontend | Blade, Tailwind CSS, Alpine.js, Vite |
| Database | MySQL (Docker) / SQLite (local & tests) |
| Testing | Pest 4 |
| DevOps | Docker Compose (app, queue worker, MySQL, Elasticsearch, Nginx, phpMyAdmin) |

## Getting started

### With Docker

```bash
cp .env.example .env
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed --seeder=DemoSeeder
docker compose exec app php artisan elasticsearch:init
docker compose exec app php artisan search:reindex
```

### Without Docker

You need PHP 8.3+, Composer, Node.js and a running Elasticsearch 8 on `localhost:9200`.

```bash
composer install && npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed --seeder=DemoSeeder
php artisan elasticsearch:init
php artisan search:reindex
php artisan storage:link
composer run dev        # server, queue worker, logs and Vite together
```

`DemoSeeder` fills the site with the data from the screenshots: categories with attributes, regions, 11 adverts, a chat, a banner and a support ticket. Every demo account uses the password `password`:

| Role | Email |
|---|---|
| Admin | `admin@demo.test` |
| Moderator | `moderator@demo.test` |
| Seller | `seller@demo.test` |
| Buyer | `buyer@demo.test` |

Swagger UI is served at `/api/documentation` (`php artisan l5-swagger:generate` rebuilds it).

## Useful commands

| Command | What it does |
|---|---|
| `php artisan elasticsearch:init` | Create the search indexes and mappings |
| `php artisan search:reindex --clear` | Rebuild the advert index from the database |
| `php artisan search:reindex-banners` | Rebuild the banner index |
| `php artisan expire:adverts` | Close adverts past their expiry date (scheduled daily at 02:00) |
| `php artisan expire:banners` | Close expired banners (scheduled daily at 02:00) |

## Tests

```bash
php artisan test
```

The suite uses an in-memory SQLite database. Search tests talk to a real Elasticsearch, so start it first (`docker compose up -d elasticsearch`).

## Project structure

```
app/
├── Http/Controllers/
│   ├── Admin/       moderation, categories, users, regions, tickets, pages
│   ├── Cabinet/     the user's own adverts, banners, dialogs, favorites, tickets
│   └── Api/         REST API mirroring the website
├── Services/        AdvertService, BannerService, Search/, Sms/
├── Events, Listeners, Jobs   search index synchronisation
├── Policies/        ownership and role checks
└── Notifications/   moderation results, SMS verification codes
```
