# StudyFlow backend

The backend is implemented with FlightPHP 3 and follows the layered structure:

`backend/routes` → `backend/services` → `backend/dao` → PDO/MySQL.

- `routes/api.php`: HTTP route registration, request parsing and response status handling.
- `middleware/AuthMiddleware.php`: bearer-token validation, account revalidation and role checks.
- `services/`: authentication, JWT signing/verification, validation/business rules, Open Library integration and logging.
- `dao/`: prepared-statement database access.
- `config/`: copy `config.example.php` to the ignored local `config.php` and set database credentials plus a random JWT secret.
- `logs/`: runtime request/error logs; never commit log files.

Install Composer dependencies from the project root and start the local app with:

```bash
composer install
php -S 127.0.0.1:8000 -t . backend/router.php
```

All `/api/v1` resource endpoints require a valid `Authorization: Bearer <token>` header, except registration and login. Student resource operations are scoped to the authenticated database account. `/users` is administrator-only. Public registration cannot create administrators.

See the root README and `docs/MILESTONE4_TEST_PLAN.md` for complete setup and verification steps.
