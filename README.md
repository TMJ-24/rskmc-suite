# RSKMC Suite — Church Management System

A full-featured church management platform built for the **Royale Samoan Kingdom Mission Church (RSKMC)**, Port Moresby, Papua New Guinea. Manages congregation members, sacramental records, assets, tithes & offerings, and provides rich analytics dashboards.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | React 19 + TypeScript + Inertia.js |
| Styling | Tailwind CSS v4 + shadcn/ui |
| Charts | Recharts + D3.js v7 |
| Database | SQLite (local) / MySQL 8 (production) |
| Build | Vite |
| Server | Nginx + PHP-FPM (EC2 Ubuntu) |

---

## Features

- **Congregation Members** — Full CRUD with member numbers, status tracking (Active, Inactive, Dedication, New Convert, Follow Up), gender, DOB, contact details, and join date
- **Baptism Records** — Sacramental records with officiant, parents, and place of baptism
- **Marriage Records** — Wedding records linked to members
- **Funeral Records** — Funeral and bereavement records
- **Tithes & Offerings** — Multi-type giving records (Tithe, Offering, Special Offering, Building Fund, Mission Fund, Thanksgiving, Projects) with PDF giving statements
- **Asset Register** — Track church property, vehicles, equipment with maintenance logs and condition tracking
- **Analytics Dashboard** — Live Recharts + D3.js charts including:
  - Member growth (area chart)
  - Monthly giving year-on-year (bar chart)
  - Records activity (line chart)
  - Age pyramid (D3 — population by age group & gender)
  - Giving calendar heatmap (D3 — GitHub-style daily giving)
  - Member status donut (D3 — animated arc)
  - Cumulative giving bar race (D3 — animated, play/pause controls)
- **Role-Based Access Control** — Four roles with graduated permissions
- **Audit Log** — Every create/update/delete action is logged with user and timestamp
- **Exports** — Excel and filtered PDF exports for Members, Assets, and Baptism Records
- **Backups** — One-click database backup with download and delete

---

## Roles

| Role | Access |
|---|---|
| `administrator` | Full access including user management, audit logs, backups |
| `pastoral_staff` | Create and edit all records; no delete, no admin |
| `council_member` | Create and edit all records; no delete, no admin |
| `data_entry_officer` | Create and edit records; no delete, no admin |

---

## Local Development

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 20+
- npm

### Setup

```bash
git clone https://github.com/Tuteveta/rskmc-suite.git
cd rskmc-suite

cp .env.example .env

composer install
php artisan key:generate
php artisan migrate --seed

npm install
npm run dev
```

The app will be available at `http://localhost:8000` (or via Laravel Herd).

### Demo Login Accounts (local development only)

When `APP_ENV=local` and no `ADMIN_EMAIL`/`ADMIN_PASSWORD` is set, `php artisan migrate --seed` creates:

| Email | Role | Password |
|---|---|---|
| `admin@rskmc.org` | Administrator | `Password@123` |
| `pastor@rskmc.org` | Pastoral Staff | `Password@123` |
| `council@rskmc.org` | Council Member | `Password@123` |
| `entry@rskmc.org` | Data Entry Officer | `Password@123` |

In production the seeder never creates these; it only creates the administrator named by `ADMIN_EMAIL` / `ADMIN_PASSWORD`.

### Running Tests

```bash
./vendor/bin/pest
```

---

## Production Deployment with Docker (recommended)

The stack has four containers:

| Service | Purpose |
|---|---|
| `caddy` | HTTPS entry point — automatic Let's Encrypt certificate, HTTP→HTTPS redirect, HSTS |
| `app` | Nginx + PHP-FPM 8.3; not exposed to the internet, only reachable through Caddy |
| `db` | MySQL 8.4 (data in the `db-data` volume) |
| `backup` | Daily database dump into the Backup page, pruned after 14 days, optionally copied to S3 |

### 1. Server

- An EC2 instance (Ubuntu 24.04, t3.small or larger) with Docker Engine and the Compose plugin installed.
- Security group inbound: **80** and **443** from anywhere (Caddy needs 80 for the certificate), **22** from your IP only.
- A DNS **A record** for your domain (e.g. `rskmc.example.org`) pointing at the instance's Elastic IP.
- For off-site backups: an S3 bucket and an **instance IAM role** allowing `s3:PutObject` on it.

### 2. Configure

```bash
git clone https://github.com/TMJ-24/rskmc-suite.git /opt/rskmc-suite
cd /opt/rskmc-suite
cp .env.docker.example .env.docker
nano .env.docker
```

Set at least:

| Variable | Value |
|---|---|
| `APP_DOMAIN` / `APP_URL` | Your domain, e.g. `rskmc.example.org` / `https://rskmc.example.org` |
| `APP_KEY` | `echo "base64:$(openssl rand -base64 32)"` |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | `openssl rand -hex 16` (each) |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | The first administrator (password ≥ 12 characters) |
| `BACKUP_S3_URI` | e.g. `s3://rskmc-backups/db` (strongly recommended) |
| `BACKUP_HEARTBEAT_URL` | Optional — a healthchecks.io ping URL to be alerted if backups stop |

`chmod 600 .env.docker` — it holds every secret.

### 3. Start

```bash
docker compose --env-file .env.docker up -d --build
docker compose --env-file .env.docker logs -f caddy app   # watch the certificate being issued
```

Log in at `https://your-domain` with the admin account, then **remove `ADMIN_PASSWORD` from `.env.docker`** (the account is never modified after creation) and create the other users from the Users page.

### Updating

```bash
cd /opt/rskmc-suite
git pull
docker compose --env-file .env.docker up -d --build   # migrations run automatically
```

### Backups and Restore

- Scheduled: daily at 02:00 Port Moresby time (`BACKUP_SCHEDULE`), kept 14 days on the server (`BACKUP_KEEP_DAYS`), and copied to `BACKUP_S3_URI` if set. Use an S3 lifecycle rule for long-term retention.
- They appear on the **Backup & Restore** page alongside manual backups, where they can be downloaded.
- Run one now: `docker compose --env-file .env.docker exec backup backup.sh`
- Restore a dump (replaces current data — take a fresh backup first):

```bash
docker compose --env-file .env.docker cp ./rskmc-backup-YYYYMMDD-HHMMSS.sql db:/tmp/restore.sql
docker compose --env-file .env.docker exec db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE" < /tmp/restore.sql && rm /tmp/restore.sql'
```

Test a restore every few months, e.g. into a scratch database, so you know the backups work.

### Monitoring

- Every container restarts automatically; `app` and `db` have health checks (`docker compose ps`).
- Set `BACKUP_HEARTBEAT_URL` so you're alerted if nightly backups stop.
- Add an uptime monitor (e.g. UptimeRobot or Route 53 health check) on `https://your-domain/up`.

### Local HTTPS Testing

Use `APP_DOMAIN=localhost`, `APP_URL=https://localhost:8443`, `HTTP_PORT=8090`, `HTTPS_PORT=8443`, then browse to `https://localhost:8443` and accept the local-certificate warning.

---

## Production Deployment without Docker (AWS EC2)

### First-Time Setup

SSH into a fresh Ubuntu 22.04 / 24.04 / 25.04 EC2 instance, then run:

```bash
curl -fsSL https://raw.githubusercontent.com/Tuteveta/rskmc-suite/master/deploy/setup-ec2.sh | bash
```

Or clone and run locally:

```bash
bash deploy/setup-ec2.sh
```

The script will automatically:

1. Update the system
2. Install PHP 8.2/8.3 (auto-detected by Ubuntu version)
3. Install and configure Nginx
4. Install MySQL 8, create the `rskmc_suite` database and user
5. Install Composer and Node.js 20
6. Clone this repository to `/var/www/rskmc-suite`
7. Configure `.env` with the instance's public IP
8. Install dependencies and build frontend assets
9. Run database migrations and seed user accounts
10. Configure Nginx virtual host and reload

On completion it prints the public URL and login credentials.

### EC2 Security Group — Required Inbound Rules

| Port | Protocol | Source |
|---|---|---|
| 22 | TCP | Your IP (SSH) |
| 80 | TCP | 0.0.0.0/0 (HTTP) |
| 443 | TCP | 0.0.0.0/0 (HTTPS, if using SSL) |

### Updating a Running Instance

```bash
cd /var/www/rskmc-suite
git pull origin master
composer install --no-dev --optimize-autoloader
npm install && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl restart php8.2-fpm nginx
```

---

## Environment Variables

Key variables to configure in `.env` for production:

```env
APP_NAME="RSKMC Suite"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://your-ec2-public-ip

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rskmc_suite
DB_USERNAME=rskmc
DB_PASSWORD=your-db-password

APP_TIMEZONE=Pacific/Port_Moresby
```

---

## Project Structure

```
app/
  Http/Controllers/     # Feature controllers (Members, Assets, Tithes, etc.)
  Models/               # Eloquent models
  Traits/Auditable.php  # Auto audit-log trait used by all models
database/
  migrations/           # All table definitions
  seeders/              # User seed only (no mock data)
deploy/
  setup-ec2.sh          # Full EC2 provisioning script
resources/
  js/
    pages/              # Inertia page components (React)
    components/
      charts/           # D3.js chart components (AgePyramid, CalendarHeatmap, DonutChart, BarRace)
      ui/               # shadcn/ui components
    layouts/            # App shell layout
  css/app.css           # Tailwind v4 theme + CSS variables
```

---

## License

Proprietary — RSKMC, Port Moresby, Papua New Guinea. All rights reserved.
