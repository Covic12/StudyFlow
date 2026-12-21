# Milestone 4 — Local verification plan

Run all tests on the same machine where MySQL and Composer are installed. Do not submit Milestone 4 based only on syntax checks.

## Environment setup
1. Install dependencies with `composer install`.
2. Import `database/studyflow.sql` into a fresh development MySQL database.
3. Copy `backend/config/config.example.php` to `backend/config/config.php`.
4. Set the database credentials and generate a JWT secret with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
5. Start the app from the project root: `php -S 127.0.0.1:8000 -t . backend/router.php`.

## API checks (Postman, Insomnia or curl)

### Public authentication
- `GET /api/health` returns 200.
- Register a new account with `POST /api/v1/auth/register` and JSON `{ "full_name": "Test Student", "email": "test.student@example.edu", "password": "TestPass123!" }`.
- Confirm response status 201, `role` is `student`, and a bearer token is returned.
- Attempt registration again with the same email; expect 409.
- Try login with a wrong password; expect 401.
- Login with the correct password; expect 200 and a JWT.

### Protected routes and ownership
- Call `GET /api/v1/auth/me` without a token; expect 401.
- Call it with the token; expect 200 and the current account.
- Call `GET /api/v1/courses` with no token; expect 401.
- Create a course with a token; expect 201 and verify its `user_id` is the authenticated account, regardless of any `user_id` supplied in the request.
- Register a second student. Confirm the second student cannot list, read, update or delete the first student's course.
- Confirm a student receives 403 from `GET /api/v1/users`.
- Confirm a student cannot grant themselves admin privileges by submitting `role: admin` during registration.

### Administrator checks
- Sign in using the development admin seed account (`admin@studyflow.local`, development password `password`) after importing the SQL seed.
- Confirm `GET /api/v1/users` returns 200 and does not include `password_hash`.
- Confirm the admin can list users, while ordinary students cannot.
- Change a test account's role in the development database and verify its next protected request uses the updated role.

### CRUD and integration
- Create, read, update and delete a course, assignment, study session, note and category.
- Verify foreign-key relationships only allow the authenticated owner to associate their own course/category.
- Update profile name/email and verify `/auth/me` returns the updated values.
- Search Learning Resources and verify the browser calls the backend `/api/v1/resources/search` endpoint (not Open Library directly).
- Sign out; confirm the access token and user are removed from `sessionStorage` and protected requests return 401.
- Inspect `backend/logs/info.log` and `backend/logs/error.log`; confirm request/error entries exist and no password or JWT is present.

## Frontend checks
- Test login, registration, refresh while signed in, sign out, and invalid/expired token handling.
- Test every navigation page and each CRUD form at desktop and mobile widths.
- Test the admin navigation using an administrator account and verify it is hidden for students.
- Verify there is no academic CRUD data in `localStorage`; resource data must be loaded from the database API.

## Record results
Record date, browser, PHP/MySQL versions, each pass/fail result, screenshots where required by the course, and every genuine defect/fix in `docs/AI_LOG.md` before submission.
