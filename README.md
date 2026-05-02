# UptimeWatch — Website Uptime Monitoring

A Laravel 11 + Vue.js 3 application that monitors client websites every 15 minutes and sends email alerts when a site goes down.

---

## Table of Contents

- [Architecture Overview](#architecture-overview)
- [Requirements](#requirements)
- [Local Setup](#local-setup)
- [Environment Configuration](#environment-configuration)
- [Database Seeding](#database-seeding)
- [Running the Application](#running-the-application)
- [Queue Workers](#queue-workers)
- [Scheduler Setup](#scheduler-setup)
- [Running Tests](#running-tests)
- [Production Deployment (LAMP + Redis)](#production-deployment)
- [Design Decisions](#design-decisions)

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                        Browser (SPA)                        │
│                      Vue.js 3 + Axios                       │
└────────────────────────────┬────────────────────────────────┘
                             │ HTTP JSON
┌────────────────────────────▼────────────────────────────────┐
│               Laravel 11 (LAMP / PHP 8.2)                   │
│                                                             │
│  GET /api/clients              → ClientController@index     │
│  GET /api/clients/{id}/websites → ClientController@websites │
│                                                             │
│  Scheduler (every 15 min)                                   │
│    └─ CheckAllWebsitesCommand                               │
│         └─ dispatches CheckWebsiteJob × N (Redis queue)     │
│               └─ Http::get(url, timeout=10s)                │
│                    └─ if DOWN → Mail::to(client)->send()    │
└──────────────┬──────────────────────────┬───────────────────┘
               │                          │
        ┌──────▼──────┐           ┌───────▼───────┐
        │  MySQL DB   │           │  Redis Queue  │
        │  clients    │           │  (monitoring) │
        │  websites   │           └───────────────┘
        └─────────────┘
```

### Key design decisions

| Decision | Rationale |
|---|---|
| **Queued jobs per website** | Each `CheckWebsiteJob` runs independently on Redis. Multiple workers check sites concurrently — critical for scaling to hundreds of clients × 10 sites. |
| **Transition-only emails** | Alert is sent only when a site transitions from UP→DOWN. This prevents the client's inbox flooding with repeated alerts every 15 minutes while the site is already known to be down. |
| **`chunk(100)` in the command** | Dispatches websites in batches of 100 to avoid loading thousands of Eloquent models into memory at once. |
| **`withoutOverlapping()`** | Prevents a new scheduler run from starting if the previous dispatch loop is still running. |
| **SPA on single Blade view** | The entire frontend is a Vue.js SPA served from one Blade template. No page reloads — fast UX. |
| **Route Model Binding** | `ClientController@websites` uses Laravel's RMB — automatic 404 if the client doesn't exist. |

---

## Requirements

- PHP >= 8.2
- Composer
- Node.js >= 18
- MySQL or MariaDB
- Redis
- (Production) AWS SES credentials for email

---

## Local Setup

```bash
# 1. Clone the repository
git clone https://github.com/YOUR_USERNAME/uptime-monitor.git
cd uptime-monitor

# 2. Install PHP dependencies
composer install

# 3. Install JS dependencies
npm install

# 4. Copy environment file and generate app key
cp .env.example .env
php artisan key:generate

# 5. Configure your database in .env (see below)

# 6. Run migrations
php artisan migrate

# 7. Seed sample data
php artisan db:seed
```

---

## Environment Configuration

Edit `.env` and set the following:

```dotenv
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=uptime_monitor
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

# Redis (queue + cache + session)
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# Queue driver (must be redis for concurrent monitoring)
QUEUE_CONNECTION=redis
CACHE_DRIVER=redis
SESSION_DRIVER=redis

# Email — use 'log' for local development
MAIL_MAILER=log
MAIL_FROM_ADDRESS="do-not-reply@example.com"

# Monitoring
MONITOR_TIMEOUT_SECONDS=10
MONITOR_SCHEDULE_MINUTES=15
```

**Production email (AWS SES):**

```dotenv
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-east-1
```

---

## Database Seeding

Client information is manually added during deployment. The seeder provides a starting dataset:

```bash
php artisan db:seed
```

To add new clients manually:

```bash
php artisan tinker
```

```php
$client = \App\Models\Client::create(['email' => 'newclient@company.com']);

// Add up to 10 websites per client
$client->websites()->createMany([
    ['url' => 'https://company.com'],
    ['url' => 'https://blog.company.com'],
]);
```

---

## Running the Application

```bash
# Terminal 1 — Laravel dev server
php artisan serve

# Terminal 2 — Vite (Vue.js hot reload)
npm run dev
```

Visit [http://localhost:8000](http://localhost:8000)

---

## Queue Workers

The monitoring system uses Redis queues. Start workers in production:

```bash
# Start a worker on the monitoring queue
php artisan queue:work redis --queue=monitoring --tries=2 --timeout=30

# For production, run multiple workers for concurrency:
# (or use Laravel Horizon / supervisor)
php artisan queue:work redis --queue=monitoring --tries=2 --timeout=30 &
php artisan queue:work redis --queue=monitoring --tries=2 --timeout=30 &
php artisan queue:work redis --queue=monitoring --tries=2 --timeout=30 &
```

**Recommended: Supervisor config** (`/etc/supervisor/conf.d/uptime-monitor.conf`):

```ini
[program:uptime-monitor-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/uptime-monitor/artisan queue:work redis --queue=monitoring --tries=2 --timeout=30 --sleep=3
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/var/www/uptime-monitor/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start uptime-monitor-worker:*
```

---

## Scheduler Setup

Add a single cron entry to run the Laravel scheduler:

```cron
* * * * * cd /var/www/uptime-monitor && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler will then trigger `monitor:check-all` every 15 minutes automatically.

---

## Running Tests

```bash
# Run all tests
php artisan test

# Run only unit tests
php artisan test --testsuite=Unit

# Run only feature tests
php artisan test --testsuite=Feature

# With coverage (requires Xdebug)
php artisan test --coverage
```

### Test suite overview

| Test | Type | What it verifies |
|---|---|---|
| `CheckWebsiteJobTest::test_marks_website_as_up_when_response_is_successful` | Unit | No email sent, `is_up = true` |
| `CheckWebsiteJobTest::test_marks_website_as_down_and_sends_email_on_http_error` | Unit | Email sent, `is_up = false` |
| `CheckWebsiteJobTest::test_does_not_send_email_when_site_stays_down` | Unit | No duplicate alerts |
| `CheckWebsiteJobTest::test_marks_website_as_down_on_connection_exception` | Unit | Timeout/DNS failures handled |
| `CheckWebsiteJobTest::test_marks_website_as_up_again_when_recovered` | Unit | Recovery recorded correctly |
| `WebsiteDownMailTest::test_mail_has_correct_subject` | Unit | Subject format `{url} is down!` |
| `WebsiteDownMailTest::test_mail_is_sent_from_do_not_reply_address` | Unit | Sender is `do-not-reply@example.com` |
| `WebsiteDownMailTest::test_mail_contains_website_url_in_body` | Unit | Email body contains the URL |
| `ClientApiTest::test_returns_all_clients_ordered_by_email` | Feature | Dropdown list order |
| `ClientApiTest::test_clients_response_only_includes_id_and_email` | Feature | No sensitive fields exposed |
| `ClientApiTest::test_returns_404_for_non_existent_client` | Feature | Route model binding 404 |
| `ClientApiTest::test_does_not_return_websites_from_other_clients` | Feature | Data isolation |
| `CheckAllWebsitesCommandTest::test_dispatches_a_job_for_every_website` | Feature | Correct job count |
| `CheckAllWebsitesCommandTest::test_jobs_are_dispatched_to_monitoring_queue` | Feature | Correct queue name |

---

## Production Deployment (LAMP + Redis)

```bash
# 1. Clone and install
git clone https://github.com/YOUR_USERNAME/uptime-monitor.git /var/www/uptime-monitor
cd /var/www/uptime-monitor
composer install --optimize-autoloader --no-dev
npm run build

# 2. Configure .env (set APP_ENV=production, APP_DEBUG=false, SES, Redis, MySQL)
cp .env.example .env
# Edit .env ...
php artisan key:generate

# 3. Migrate
php artisan migrate --force

# 4. Seed (first time only)
php artisan db:seed --force

# 5. Optimise
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Set permissions
chown -R www-data:www-data storage bootstrap/cache

# 7. Setup supervisor (see above) and cron (see above)
```

---

## Project Structure

```
uptime-monitor/
├── app/
│   ├── Console/Commands/
│   │   └── CheckAllWebsitesCommand.php   # Dispatches check jobs every 15 min
│   ├── Http/Controllers/
│   │   └── ClientController.php          # API: clients + their websites
│   ├── Jobs/
│   │   └── CheckWebsiteJob.php           # Checks one URL, sends alert if down
│   ├── Mail/
│   │   └── WebsiteDownMail.php           # Alert email mailable
│   └── Models/
│       ├── Client.php
│       └── Website.php
├── config/
│   └── monitoring.php                    # Timeout, schedule, max websites
├── database/
│   ├── factories/                        # ClientFactory, WebsiteFactory
│   ├── migrations/                       # clients, websites tables
│   └── seeders/
│       └── DatabaseSeeder.php            # Sample deployment data
├── resources/
│   ├── js/
│   │   ├── App.vue                       # Full SPA (select, list, dialog)
│   │   ├── app.js
│   │   └── bootstrap.js
│   └── views/
│       ├── app.blade.php                 # SPA shell
│       └── emails/
│           └── website-down.blade.php    # Down alert email template
├── routes/
│   ├── web.php                           # / SPA + /api/* routes
│   └── console.php                       # Scheduler definition
└── tests/
    ├── Feature/
    │   ├── ClientApiTest.php
    │   └── CheckAllWebsitesCommandTest.php
    └── Unit/
        ├── CheckWebsiteJobTest.php
        └── WebsiteDownMailTest.php
```
