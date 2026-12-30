# Project template

A PHP web application with Docker, Nginx, PostgreSQL, pgAdmin, and Mailpit.

## Functions

| Area | What it does |
|---|---|
| Routing & MVC | Custom lightweight regex-based router dispatching to controller actions |
| Default page | Login form served at `/` (and `/login`) |
| Connections | Connections list (`/connections`) fetched as JSON from `GET /connections/data` via the Fetch API and rendered client-side by `connections.js`; filters for departure date (first 25 departures after the chosen date) and passenger count (1–8, also filters by available seats) work without a page reload |
| Registration | Account registration with server-side validation, CSRF protection and PostgreSQL persistence (`POST /register`) |
| Authentication | Login with `password_verify()`, session ID regeneration and CSRF-protected logout (`POST /login`, `POST /logout`) |
| Admin panel | Admin-only ferry operator management: create (`name`/`email`/`password`) and delete operator accounts (`GET /admin`, `POST /admin/operators`, `POST /admin/operators/{id}/delete`) |
| Operator panel | FERRY_OPERATOR-only fleet management: create/delete ferries, add/delete cabins with place limits and schedule/delete ferry connections (`GET /operator`, `POST /operator/...`) |
| Static assets | Serving static files from `public/static/` via `StaticController` |
| Error Handling | Custom 404 page for unmatched routes |
| Database | PostgreSQL 16 server for data storage |
| Database Management | pgAdmin 4 web UI for database administration |
| Mail Testing | Mailpit for capturing and viewing sent emails |

## Tech stack

| Layer | Technologies |
|---|---|
| Backend | PHP 8.3 (FPM) with PSR-4 autoloading & Composer 2 |
| Architecture | Custom MVC (Routing, Controllers, Views) |
| HTTP server | Nginx |
| Database | PostgreSQL 16 |
| Database Admin | pgAdmin 4 |
| Mail Testing | Mailpit |
| Containerization | Docker Compose |

### PHP Environment & Extensions

- **Composer**: 2.x (PSR-4 autoloading for `App\` and the `src/` sub-namespaces)
- **Extensions**: `pdo_pgsql`, `pgsql`, `gd` (with JPEG support), `zip`, `opcache`, `bcmath`, `mbstring`
- **Configuration Defaults**:
  - `memory_limit = -1`
  - `upload_max_filesize = 512M`
  - `post_max_size = 512M`
  - `max_file_uploads = 20`

## Application Routing & Endpoints

| Method | URI | Controller Action | Description |
|---|---|---|---|
| `GET` | `/` | `LoginController::index` | Default page: login form |
| `GET` | `/connections` | `ConnectionsController::index` | Connections page shell; the list itself is loaded by `connections.js` |
| `GET` | `/connections/data?date=YYYY-MM-DD&passengers=N` | `ConnectionsController::data` | JSON: first 25 departures on or after `date` (defaults to today) with seats for `passengers` (defaults to 2, range 1–8). Malformed parameters return `400` with `{"error": "…"}` |
| `GET` | `/book/{id}` | `BookController::show` | Booking steps by numeric ID: `1` = cabin selection, `2` = details |
| `GET` | `/register` | `RegisterController::index` | Registration form with CSRF token |
| `POST` | `/register` | `RegisterController::register` | Create an account, then `303` redirect to `/login?registered=1` |
| `GET` | `/login` | `LoginController::index` | Login form with CSRF token; shows a success banner when `?registered=1` is present |
| `POST` | `/login` | `LoginController::login` | Verify credentials and start an authenticated session, then `303` redirect to `/admin` (admins), `/operator` (ferry operators) or `/connections` (everyone else) |
| `POST` | `/logout` | `LoginController::logout` | Validate the CSRF token, destroy the session and redirect to `/login` |
| `GET` | `/dashboard` | `DashboardController::index` | `303` redirect to `/admin` (ADMIN) or `/operator` (FERRY_OPERATOR); everyone else gets the 404 page |
| `GET` | `/admin` | `AdminController::index` | Admin panel listing ferry operators (ADMIN role only; others are redirected) |
| `POST` | `/admin/operators` | `AdminController::createOperator` | Create a ferry operator account, then `303` redirect to `/admin?created=1` |
| `POST` | `/admin/operators/{id}/delete` | `AdminController::deleteOperator` | Delete the operator account, then `303` redirect to `/admin?deleted=1` (or `?deleted=0` when nothing matched) |
| `GET` | `/operator` | `OperatorController::index` | Operator panel: own ferries, cabins and scheduled connections (FERRY_OPERATOR role only) |
| `POST` | `/operator/ferries` | `OperatorController::createFerry` | Create a ferry owned by the logged-in operator, then `303` redirect to `/operator?ferry_created=1` |
| `POST` | `/operator/ferries/{id}/delete` | `OperatorController::deleteFerry` | Delete a ferry (its cabins and connections cascade), then `303` redirect to `/operator?ferry_deleted=1` |
| `POST` | `/operator/ferries/{id}/cabins` | `OperatorController::createCabin` | Add a cabin with a place limit to one of the operator's ferries, then `303` redirect to `/operator?cabin_created=1` |
| `POST` | `/operator/cabins/{id}/delete` | `OperatorController::deleteCabin` | Delete a cabin, then `303` redirect to `/operator?cabin_deleted=1` |
| `POST` | `/operator/connections` | `OperatorController::createConnection` | Schedule a connection for one of the operator's ferries, then `303` redirect to `/operator?connection_created=1` |
| `POST` | `/operator/connections/{id}/delete` | `OperatorController::deleteConnection` | Delete a connection, then `303` redirect to `/operator?connection_deleted=1` |
| `*` | *(unmatched)* | `DefaultController::notFound` | 404 Not Found response |

## Environment variables

Copy `.env.example` to `.env` and adjust the values as needed:

```bash
cp .env.example .env
```

The application talks to PostgreSQL through `DB_HOST`, `DB_PORT`, `DB_NAME`,
`DB_USER` and `DB_PASSWORD`. These are not listed in `.env`: `docker-compose.yaml`
derives them for the `php` service from the `POSTGRES_*` variables, so there is a
single source of truth. Inside Docker the database host is `db` and its port is
`5432`; from the host it is `localhost:${POSTGRES_PORT}`.

## Quick start

```bash
git clone https://github.com/Mandeson/wdpai-project.git
cd wdpai-project
cp .env.example .env
docker compose up --build -d
```

### Services & Access URLs

- **Application**: http://localhost:8080
- **pgAdmin**: http://localhost:5050
- **Mailpit Web UI**: http://localhost:8025
- **PostgreSQL**: `localhost:5433`

## Database

PostgreSQL stores data in the named `pg-data` volume. Init migrations from
`docker/db/init/` run automatically **only when the data directory is empty**:

- `001_schema.sql` — creates `users`, `ferries`, `cabins` and `connections`,
  including constraints and indexes.
- `002_seed.sql` — inserts the demo accounts, ferries, cabins and connections.

The `users` table stores a `password_hash` (never a plain-text password), a `role`
(`USER`/`ADMIN`/`FERRY_OPERATOR`) and a case-insensitive unique index on `LOWER(email)`.
The `FERRY_OPERATOR` role belongs to accounts created through the admin panel.

Fleet data is owned per account: `ferries.operator_id` references the operator
that created the vessel, `cabins.ferry_id` and `connections.ferry_id` reference
the vessel. Deleting a ferry cascades to its cabins and connections. A cabin
carries its own `places` limit — the seats shown for a crossing are the sum of
the ferry's cabin places. A connection stores the route (`departure_port`/
`arrival_port`), the schedule (`departure_date`, `departure_time`, `arrival_time`)
and the base fare per passenger; a unique index prevents the same ferry from
leaving the same port twice at the same moment.

### ERD

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password_hash
        varchar role
        timestamptz created_at
    }
    FERRIES {
        bigint id PK
        bigint operator_id FK
        varchar name
        timestamptz created_at
    }
    CABINS {
        bigint id PK
        bigint ferry_id FK
        varchar name
        integer places
        numeric price
        timestamptz created_at
    }
    CONNECTIONS {
        bigint id PK
        bigint ferry_id FK
        varchar departure_port
        varchar arrival_port
        date departure_date
        time departure_time
        time arrival_time
        numeric price
        timestamptz created_at
    }
    USERS ||--o{ FERRIES : owns
    FERRIES ||--o{ CABINS : "has cabins"
    FERRIES ||--o{ CONNECTIONS : "sails"
```

### Demo accounts

| Email | Password | Role |
|---|---|---|
| `demo@ferryway.test` | `FerrywayDemo123!` | `USER` |
| `admin@ferryway.test` | `FerrywayAdmin123!` | `ADMIN` |
| `operator@ferryway.test` | `FerrywayOperator123!` | `FERRY_OPERATOR` |
| `northline@ferryway.test` | `FerrywayOperator123!` | `FERRY_OPERATOR` |
| `bluewater@ferryway.test` | `FerrywayOperator123!` | `FERRY_OPERATOR` |
| `atlantic@ferryway.test` | `FerrywayOperator123!` | `FERRY_OPERATOR` |

Passwords are stored as bcrypt hashes produced by `password_hash()`.

### Reset the database

Schema or seed changes require recreating the volume so the init scripts run again:

```bash
docker compose down -v
docker compose up --build -d
```

> This deletes all data, including accounts created through the registration form.

## Project structure

```
wdpai-project/
├── composer.json          # Composer PSR-4 autoload configuration
├── docker-compose.yaml
├── .env.example           # Documented environment variables (copy to .env)
├── docker/                # Docker configuration files
│   ├── db/
│   │   ├── Dockerfile
│   │   └── init/
│   │       ├── 001_schema.sql  # users, ferries, cabins, connections DDL
│   │       └── 002_seed.sql    # demo accounts, ferries, cabins, connections
│   ├── nginx/
│   │   ├── Dockerfile
│   │   └── nginx.conf
│   └── php/
│       ├── Dockerfile
│       └── php-fpm-env.conf
├── public/                # Publicly accessible application root
│   ├── index.php          # Front controller & route definitions
│   ├── static/            # Static assets (CSS, JS, images)
│   │   └── connections.js # Fetch of /connections/data + card rendering, selection, date/passenger/port filters
│   └── views/             # HTML / PHP template views
│       ├── admin.html.php
│       ├── book-cabin.html.php
│       ├── book-details.html.php
│       ├── connections.html.php
│       ├── login.html.php
│       ├── not-found.html.php
│       ├── operator.html.php
│       └── register.html.php
└── src/                   # Application source code
    ├── Routing.php        # Custom regex-based router
    ├── controllers/       # Controller classes
    ├── database/          # App\Database\Connection (PDO factory)
    ├── exceptions/        # App\Exceptions\ValidationException
    ├── models/            # App\Models\{User, Ferry, Cabin, FerryConnection}
    ├── repositories/      # App\Repositories\{User, Ferry, Cabin, FerryConnection}Repository
    ├── security/          # App\Security\Csrf
    ├── services/          # App\Services\{Registration, Operator, Ferry, Connection}Service
    └── session/           # App\Session\Session
```

## Development rules

- Small, logical commits.
- Secrets only in `.env`.

