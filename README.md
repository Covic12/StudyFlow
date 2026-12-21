# StudyFlow — Student Academic & Study Management System

StudyFlow is a responsive single-page application for university students to manage courses, assignments, study sessions, notes and academic categories. The application uses a PHP/FlightPHP REST API, MySQL through PDO, JWT authentication, student/admin authorization, and the Open Library Search API.

## Technology stack
- Frontend: HTML5, CSS3, vanilla JavaScript, Bootstrap 5
- Backend: PHP 8.1+, FlightPHP 3, layered routes → services → DAO → PDO
- Database: MySQL 8+ / InnoDB / utf8mb4
- Authentication: signed HS256 JSON Web Tokens (JWT), PHP `password_hash()` / `password_verify()`
- API documentation: OpenAPI 3.0 and Swagger UI
- External API: Open Library Search API (called through the backend)

## Features
- Account registration and login
- Student and administrator roles
- JWT-protected API endpoints and current-user profile
- Owner-scoped course, assignment, study-session, note and category CRUD
- Administrator-only user listing/management endpoints
- Dashboard, course management, assignment tracking, study planner, notes and categories
- Learning-resource search through the backend Open Library integration
- Request and error logging

## Database entities
1. Users
2. Courses
3. Categories
4. Assignments
5. Study Sessions
6. Notes

See [`database/ERD.md`](database/ERD.md), [`database/SCHEMA.md`](database/SCHEMA.md), and [`database/studyflow.sql`](database/studyflow.sql).

## Project structure
```text
studyflow/
├── index.html
├── frontend/
│   ├── css/styles.css
│   └── js/
│       ├── app.js
│       ├── data.js                 # legacy M1 sample fixture; not used for live CRUD
│       └── services/api.js         # authenticated API client
├── backend/
│   ├── config/                     # config.php is local and git-ignored
│   ├── dao/
│   ├── middleware/AuthMiddleware.php
│   ├── routes/api.php
│   ├── services/                   # auth, JWT, entity services, logging, Open Library
│   ├── logs/                       # runtime logs, git-ignored
│   ├── index.php
│   └── router.php
├── database/
├── docs/api/                       # OpenAPI + Swagger UI
├── tests/
└── AGENTS.md
```

## Local setup

### 1. Requirements
- PHP 8.1 or newer
- PHP extensions: `pdo_mysql`, `openssl`; `mbstring` is recommended
- MySQL 8+
- Composer

### 2. Install PHP dependencies
From the project root:
```bash
composer install
```

### 3. Create the database
Import the development schema using MySQL Workbench or:
```bash
mysql -u YOUR_MYSQL_USER -p < database/studyflow.sql
```
The SQL script creates/selects the `studyflow` database and recreates the six development tables. **It drops existing tables first; use it only for a fresh development database or after backing up data.**

### 4. Configure credentials and JWT signing key
Copy `backend/config/config.example.php` to `backend/config/config.php`. Set your local database credentials and set the empty JWT secret to a cryptographically random secret of at least 32 characters. Generate one with:
```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```
Never commit `backend/config/config.php`, database credentials or the JWT secret. The file is excluded by `.gitignore`.

### 5. Start the application
From the project root:
```bash
php -S 127.0.0.1:8000 -t . backend/router.php
```
Open the application at `http://127.0.0.1:8000`.

- Health check: `http://127.0.0.1:8000/api/health`
- Swagger UI: `http://127.0.0.1:8000/docs/api/swagger.html`
- OpenAPI source: `docs/api/openapi.yaml`

The frontend uses `/api/v1` on the same origin. If the frontend is hosted on a different origin, add that exact origin to `cors.allowed_origins` in local `config.php`; do not use a wildcard with bearer-token requests.

## Authentication and roles
- `POST /api/v1/auth/register` accepts `full_name`, `email`, and `password`; the server always assigns the `student` role.
- `POST /api/v1/auth/login` returns a signed access token and user profile.
- Protected requests must send `Authorization: Bearer YOUR_TOKEN`.
- `GET /api/v1/auth/me` returns the current account; `PATCH /api/v1/auth/profile` updates its name/email.
- `POST /api/v1/auth/logout` is stateless: the browser discards its token. A copied token remains usable until its expiry (one hour by default).
- Student data routes derive `user_id` from the verified token; submitted owner IDs are not trusted. The middleware rechecks the account and current role in MySQL on each protected request, so deleted accounts and role changes take effect immediately. Students can only access their own records.
- `/api/v1/users` endpoints require the `admin` role. Do not grant admin privileges through public registration. Assign an administrator role only through a trusted local database operation.

### Development seed accounts
The SQL seed includes:
- Student: `alex@student.edu`
- Administrator: `admin@studyflow.local`
- Development password for both: `password`

These are development-only credentials. Change them before any public deployment. New registrations create student accounts only.

## REST API
All resource routes use `/api/v1` and require a bearer token:
- `/courses`
- `/assignments`
- `/study-sessions`
- `/notes`
- `/categories`
- `/users` (administrator only)

Each resource supports collection `GET`, item `GET /{id}`, `POST`, `PUT`/`PATCH`, and `DELETE` as applicable. Student resource queries are owner-scoped.

Learning resources: `GET /api/v1/resources/search?q=database&limit=10` proxies Open Library, applies a timeout and result limit, and returns a safe error if the provider is unavailable.

## Logging
Runtime request metadata is written to `backend/logs/info.log`; server errors are written to `backend/logs/error.log`. Logs are excluded from Git. Passwords, JWTs and authorization headers must not be written to logs.

## Tests
Run syntax and unit smoke tests:
```bash
find backend -name "*.php" -print0 | xargs -0 -n1 php -l
node --check frontend/js/app.js
node --check frontend/js/services/api.js
php tests/service_smoke_test.php
php tests/auth_smoke_test.php
```
Run the DAO integration test after configuring MySQL and enabling `pdo_mysql`:
```bash
php tests/dao_smoke_test.php
```
Then complete browser-level tests for registration/login, roles, owner isolation, CRUD, profile changes, logout and Open Library search. A successful syntax check is not a substitute for testing against a live MySQL database.

## Milestone workflow
Use a separate Git branch for each milestone (`milestone1`, `milestone2`, `milestone3`, `milestone4`). Preserve previous milestone branches. Follow the course LMS instructions for pull requests, reviewers and submission.

## AI usage documentation
See [`AGENTS.md`](AGENTS.md) and [`docs/AI_LOG.md`](docs/AI_LOG.md). Review, test and understand the generated code before submitting it.
