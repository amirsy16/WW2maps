# WW2 Map — Backend API

Laravel 11 REST API for the **WW2 Interactive Map** project. Serves geo-located World War II events with bilingual support (English / Indonesian).

---

## Table of Contents

1. [Requirements](#requirements)
2. [Getting Started](#getting-started)
3. [Environment Variables](#environment-variables)
4. [Database & Seeding](#database--seeding)
5. [API Endpoints](#api-endpoints)
6. [Security Notes](#security-notes)
7. [Frontend Guide](#frontend-guide)
8. [License](#license)

---

## Requirements

| Tool | Version |
|------|---------|
| PHP  | ≥ 8.2   |
| Composer | latest |
| MySQL | 5.7+ / 8+ |
| Node.js | ≥ 18 (for Vite assets) |
| Laragon / Laravel Herd / XAMPP | any |

---

## Getting Started

```bash
# 1. Clone the repository
git clone https://github.com/YOUR_USERNAME/ww2map-backend.git
cd ww2map-backend

# 2. Install PHP dependencies
composer install

# 3. Copy environment file and generate app key
cp .env.example .env
php artisan key:generate

# 4. Configure your database in .env (see section below)

# 5. Run migrations and seed data
php artisan migrate --seed

# 6. (Optional) Install JS dependencies
npm install && npm run build

# 7. Start dev server
php artisan serve
```

The API will be available at `http://127.0.0.1:8000/api`.

---

## Environment Variables

Copy `.env.example` to `.env` and fill in the values. **Never commit `.env` to version control.**

Key variables to configure:

| Variable | Description | Example |
|----------|-------------|---------|
| `APP_KEY` | Auto-generated app encryption key | `base64:...` |
| `APP_URL` | Your local dev URL | `http://ww2map.test` |
| `DB_DATABASE` | MySQL database name | `ww2` |
| `DB_USERNAME` | MySQL username | `root` |
| `DB_PASSWORD` | MySQL password | *(empty for Laragon)* |

---

## Database & Seeding

```bash
# Run all migrations
php artisan migrate

# Seed with WW2 event data
php artisan db:seed --class=Ww2EventSeeder

# Or run both together
php artisan migrate --seed
```

The seeder imports data from `ww2_events.json`, `ww2_events_additional.json`, and `ww2_events_extended.json`.

---

## API Endpoints

Base URL: `/api`

### `GET /api/events`

Returns all WW2 events. Supports filtering via query parameters.

| Parameter | Type | Description |
|-----------|------|-------------|
| `lang` | `en` \| `id` | Response language (default: `en`) |
| `year` | integer | Filter by year (e.g. `1944`) |
| `type` | string | Filter by event type (e.g. `invasion`, `land_battle`) |
| `side` | string | Filter by side: `axis` or `allied` |
| `importance_min` | integer | Minimum importance score (1–10) |

**Example:**
```
GET /api/events?lang=id&year=1944&side=allied
```

**Response:**
```json
{
  "data": [ { "id": "event_001", "title": "...", "date": "1939-09-01", ... } ],
  "total": 20,
  "lang": "en"
}
```

---

### `GET /api/events/{id}`

Returns a single event by its string ID.

| Parameter | Type | Description |
|-----------|------|-------------|
| `lang` | `en` \| `id` | Response language (default: `en`) |

**Example:**
```
GET /api/events/event_001?lang=id
```

| Status | Meaning |
|--------|---------|
| `200` | Success |
| `404` | Event not found |

---

## Security Notes

- `.env` is excluded from version control via `.gitignore` — **never commit it**
- `APP_KEY` must remain secret — regenerate with `php artisan key:generate` on new installations
- `APP_DEBUG=false` in production
- `APP_ENV=production` in production
- Sensitive files also ignored: `.env.backup`, `.env.production`, `.env.local`, `/auth.json`, `/storage/*.key`

---

## Frontend Guide

See [FRONTEND_GUIDE.md](FRONTEND_GUIDE.md) for full documentation on integrating the Next.js frontend with this API, including data shapes, i18n usage, and CORS notes.

---

## License

MIT

