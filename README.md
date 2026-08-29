# Bedding — Blockchain-Based Tender Platform

## Description

**Bedding** is a web application for managing tenders and bids between **clients** (tender issuers) and **contractors** (bidders). It combines a Laravel backend with an EVM-compatible blockchain (e.g. Polygon) so that project lifecycle and bid outcomes are anchored on-chain while the app handles registration, evaluation, and dashboards.

Clients create projects with conditions and deadlines; contractors submit technical and financial bids. Technical evaluation is done by the client, then the project is opened on the blockchain (after the deadline), a winner is selected on-chain, and the result is reflected in the local database. The system supports Arabic and English with RTL layout.

---

## Project Aim

- Provide a **transparent, auditable** tender process by recording project creation, opening, and winner selection on the blockchain.
- Give **clients** a single place to publish projects, evaluate technical bids, and open projects on-chain to select a winner.
- Give **contractors** a single place to discover projects, submit encrypted bids, and track their status.
- Give **admins** tools to manage clients, contractors, and projects (approval, lists, alerts).
- Support **bilingual (Arabic/English)** and RTL for a wide user base.

---

## Workflow

1. **Registration & approval**
   - Clients and contractors register; admins approve accounts.
   - Contractors (and optionally clients) connect or register an EVM wallet used for on-chain actions.

2. **Project creation (client)**
   - Client creates a project: title, major/category, conditions, deadline, attachments.
   - Project is created on the blockchain (e.g. deadline, conditions hash); local DB stores full details.

3. **Bidding (contractor)**
   - Contractors see available projects and submit bids (technical + financial).
   - Bid data is stored locally; financial commitment (and optionally hashes) can be sent on-chain via scripts.

4. **Technical evaluation (client)**
   - Client evaluates technical bids (accept/reject).
   - Technical status can be updated on-chain via scripts.

5. **Project opening (client)**
   - After the deadline, client opens the project on the blockchain (if not already opened).
   - System selects the winner on-chain (e.g. first accepted technical bid or contract logic).
   - Winner and amounts are read from the blockchain and synced to the local DB.

6. **Ongoing management**
   - All parties use dashboards (admin, client, contractor) for projects, bids, alerts, and profile/settings.

---

## Features

- **Three roles:** Admin, Client, Contractor — each with dedicated login and dashboard.
- **Project management:** Create, edit, list projects; conditions, categories, deadlines, attachments.
- **Bidding:** Submit bids (technical + financial); client-side technical evaluation with status updates.
- **Blockchain integration:** Project creation, opening, winner selection, and optional bid/technical updates via Node scripts and Laravel `BlockchainService`.
- **EVM wallets:** Clients/contractors can link EVM wallets for on-chain operations.
- **Notifications & alerts:** In-app alerts and notification redirects for key events.
- **Bilingual UI:** Arabic and English with RTL support and locale switching.
- **Responsive UI:** Tailwind-based layouts; dark mode support.
- **Security:** Separate auth guards per role; verification status; encrypted/sensitive bid handling as configured.

---

## Used Technologies

| Layer | Technology |
|-------|------------|
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | Blade, Tailwind CSS v4, Alpine.js, Vite |
| Database | MySQL (configurable via `.env`) |
| Blockchain | EVM (e.g. Polygon); RPC + Node.js scripts (ethers.js) |
| Scripts | Node.js (ES modules, `.mjs`) for createProject, openProject, selectWinner, submitBid, getProjectState, etc. |
| Localization | Laravel lang (e.g. `lang/en.json`, `lang/ar.json`) |
| Other | ApexCharts (dashboards), Flatpickr (date picker), Composer, npm |

---

## Operate and Deploy Steps

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+ and npm
- MySQL (or compatible DB)
- Access to an EVM RPC (e.g. Polygon) and any keys/wallets required by your scripts

### 1. Clone the Repository

```bash
git clone <repository-url>
```


### 2. Install PHP Dependencies

```bash
cd project
composer install
```

This command will install all Laravel dependencies defined in `composer.json`.

### 3. Install Node.js Dependencies

```bash
npm install
```

Or if you prefer yarn or pnpm:

```bash
# Using yarn
yarn install

# Using pnpm
pnpm install
```



### 4. Environment Configuration

Copy the example environment file:

```bash
cp .env.example .env
```

**For Windows users:**

```bash
copy .env.example .env
```

**Or create it programmatically:**

```bash
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

- Configure `.env`: database (`DB_*`), `APP_URL`, `APP_LOCALE` if needed.
- Set blockchain RPC and any wallet/keys used by Node scripts (e.g. `BLOCKCHAIN_RPC_URL`, and script-specific env if used).
#### Generate Application Key :

```bash
php artisan key:generate
```


### 6. Configure Database

#### Option A: Using MySQL/PostgreSQL

Update your `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=blockchain_bedding_db
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

Create the database:

```bash
# MySQL
mysql -u root -p -e "CREATE DATABASE blockchain_bedding_db;"

# PostgreSQL
createdb blockchain_bedding_db
```

Run migrations:

```bash
php artisan migrate
```


```bash
php artisan db:seed
```




### 7. Storage and assets

```bash
php artisan storage:link
npm install
npm run build
```

### 8. Run locally

```bash
# Terminal 1
php artisan serve

# Terminal 2 (if you need hot reload)
npm run dev
```

Visit `http://localhost:8000` (or your `APP_URL`). Use admin/client/contractor login routes as configured in `routes/web.php`.

### 9. Production deploy

- Set `APP_ENV=production`, `APP_DEBUG=false`, and correct `APP_URL`.
- Run `npm run build` and point the web server document root to `public/`.
- Run `php artisan config:cache`, `route:cache`, `view:cache` as needed.
- Ensure queue worker runs if you use queues: `php artisan queue:work`.
- Ensure Node scripts are invoked by your backend (or cron) with the right env and RPC/wallet config.
- Restrict writable dirs to `storage` and `bootstrap/cache`; keep `.env` out of the repo.

---

## Screenshots

_Screenshots will be added here later._

<!--
Example structure you can use when adding images:

### Welcome / Home
![Welcome](docs/screenshots/welcome.png)

### Admin Dashboard
![Admin Dashboard](docs/screenshots/admin-dashboard.png)

### Client – Projects
![Client Projects](docs/screenshots/client-projects.png)

### Contractor – Bids
![Contractor Bids](docs/screenshots/contractor-bids.png)
-->
