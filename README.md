# Realtime Chat System (Messenger-Style)

A Laravel-based one-to-one chat application inspired by Messenger.

## Features

- User registration, login, and logout
- Contact list of all other users
- One-to-one conversations (created automatically on first message)
- Message history per conversation
- Unread message badge per contact
- Auto-refresh chat updates (polling)
- Responsive chat interface for desktop and mobile

## Tech Stack

- Laravel 12
- PHP 8.2+
- Blade templates
- Vite (frontend assets)
- MySQL or SQLite

## Quick Start

1. Install dependencies

```bash
composer install
npm install
```

2. Create environment file

```bash
copy .env.example .env
php artisan key:generate
```

3. Choose your database (MySQL or SQLite)

4. Run migrations

```bash
php artisan migrate
```

5. Build assets and run app

```bash
npm run build
php artisan serve
```

Open: `http://127.0.0.1:8000`

## Database Configuration

### Option A: MySQL

Set these values in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chat_app
DB_USERNAME=root
DB_PASSWORD=
```

Then run:

```bash
php artisan config:clear
php artisan migrate
```

### Option B: SQLite

Set these values in `.env`:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Create the file if needed:

```bash
type nul > database\database.sqlite
php artisan config:clear
php artisan migrate
```

## Usage

1. Register at least two accounts.
2. Log in with one account.
3. Select another user from the People panel.
4. Send and receive messages.

For testing two users locally, use a second browser or an incognito/private window.

## Useful Commands

```bash
php artisan migrate
php artisan test
npm run dev
npm run build
```

## Project Notes

- Root route redirects to `/chat`.
- If `DB_CONNECTION` is not set, Laravel may fall back to the default driver from config.
- Current chat flow is polling-based (not websocket-based).

## License

This project is open-sourced under the MIT license.
