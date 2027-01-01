# AGENTS.md – context for AI coding assistants

## Project

StanPlus is the single-page website of StanPlus d.o.o., one real estate company that builds and sells its own apartments in Bosnia and Herzegovina (Sarajevo, Mostar, Tuzla, Banja Luka, Zenica). It is not a marketplace or agency: visitors browse the company's apartments and send inquiries to the company; company staff (admin role) manage apartments, cities, users and inquiries. Prices are in KM. It is a university project (IT 2001 – Web Programming, IBU). The author must be able to explain every line of code at the defense, so prefer simple, readable code over clever code.

## Technology stack

- Backend: PHP 8.2+, FlightPHP 3, PDO, MySQL, firebase/php-jwt 7 (HS256; the key in `JWT_SECRET` must be at least 32 characters); libraries via Composer (`backend/composer.json`, `config.platform.php` = 8.2.0, so the code must stay PHP 8.2 compatible)
- Local development: the backend runs with Homebrew PHP (8.5) and its built-in server: `php -S localhost:8000 backend/server.php` from the project root. XAMPP provides the database (MariaDB 10.4); XAMPP's PHP 8.0 is too old for swagger-php 6, never use it for the backend. SQL must work on both MySQL 8 and MariaDB 10.4: use `utf8mb4_unicode_ci`, no MySQL-8-only features.
- Frontend: plain HTML, CSS, JavaScript, jQuery 3.7.1 (AJAX, as in lecture 10), Bootstrap 5.3.3, Bootstrap Icons, Leaflet 1.9.4 with OpenStreetMap tiles; all from the jsDelivr CDN with pinned versions
- API documentation: OpenAPI (swagger-php 6, PHP attributes) + Swagger UI (from the jsDelivr CDN, pinned version)
- External API: OpenStreetMap Nominatim (geocoding apartment addresses)
- Hosting: Railway, a Docker image built from `Dockerfile` (PHP 8.2, the same `backend/server.php` router) and a MySQL database; live at https://stanplus-production.up.railway.app

## Architecture rules

1. Backend and frontend code are never mixed. The backend returns JSON only; no PHP inside HTML.
2. Backend layers: `routes` → `services` → `dao`. Routes never call DAOs directly. Only services call DAOs.
3. Every DAO extends `BaseDao`, which holds the shared PDO connection and the reusable CRUD methods (`get_all`, `get_by_id`, `count_all`, `add`, `update`, `delete`, transactions). A child DAO passes its table name and its writable columns; columns not in that whitelist are dropped.
   - All SQL uses PDO prepared statements (real ones: `ATTR_EMULATE_PREPARES` is off); never concatenate user input into SQL.
   - Table, column and sort names can't be placeholders: only use names from a fixed list in the code (e.g. `ApartmentDao::SORTS`).
   - `UserDao` never returns `password_hash`; only `get_by_email()` does, for login.
   - Writes that must happen together run in a transaction (`begin_transaction`, `commit`, `rollback`).
4. Middleware is registered once in `backend/index.php` (`auth_middleware` = `AuthMiddleware`, `admin_middleware` = `RoleMiddleware('admin')`) and attached to route groups: `Flight::group('', function () { ... }, [Flight::auth_middleware()])` for logged-in routes, `[Flight::auth_middleware(), Flight::admin_middleware()]` for admin routes. Never copy auth or role checks into individual routes. Middleware throws `UnauthorizedException` (401) or `ForbiddenException` (403) instead of returning `false` (Flight would answer a plain-text 403).
5. Error responses are JSON (`{"error": "message"}`) and never expose stack traces, SQL or file paths.
6. Secrets (DB credentials, JWT secret, API settings) are read only from `backend/config/config.php`, which is not committed. When adding a new setting, also add it to `config.example.php`.
7. Frontend is a SPA: navigation uses the hash router in `frontend/js/app.js`; views are HTML files in `frontend/views/`. No full page reloads.
8. Only `frontend/js/rest-client.js` calls `$.ajax` (one `RestClient`, lecture 10); it adds `Authorization: Bearer <token>` and handles 401 (token deleted, login page), 403 and 0 in one place. Page scripts call `RestClient.get/post/put/delete`, never `$.ajax` or `fetch` for API data. (If Milestone 5 asks for `frontend/js/services/`, the entity calls move there and still go through `RestClient`.)
9. External API calls always have a timeout, handle errors, log failures to the error log and let the app keep working.
10. Every entity service extends `BaseService` (`AuthService` and `NominatimService` are helpers, not entity services): it lists the fields a client may send (`$create_fields`, `$update_fields`; everything else is dropped) and puts its rules in `validate()`, using `Validator` for the common checks. A broken rule throws an exception from `backend/utils/exceptions.php` (`ValidationException` 400, `UnauthorizedException` 401, `ForbiddenException` 403, `NotFoundException` 404, `ExternalServiceException` 503). Services never read HTTP input, never write SQL and never choose a status code themselves.
11. Fields the server owns are never taken from the client: ids, `created_at`, `password_hash` (the client sends `password`, the service hashes it), apartment coordinates and `created_by`, `is_primary` of images, an inquiry's `status` and `admin_reply` on create, and the `user_id` of an inquiry or favorite (it comes from the token).
12. Services are registered once in `backend/index.php` (`Flight::register('apartment_service', 'ApartmentService')`) and used in routes as `Flight::apartment_service()`. A route reads its input, calls one service method and answers with `Flight::json()`; no rules, no SQL and no try/catch in routes. The error handler in `index.php` turns every exception into `{"error": "..."}` (anything that isn't an `HttpException` becomes a generic 500, details only in the error log).
13. Every route is documented in `backend/public/v1/docs/paths/<Entity>Paths.php` in the same commit, with every status it can return. Shared schemas live in `doc_setup.php`: `#[OA\Schema]` attributes go only on the `OpenApiSchemas` class (swagger-php drops schemas on a class that also carries `#[OA\Response]` or `#[OA\Parameter]`). `test_routes.php` checks that every `$ref` in the document exists. A protected operation also gets `security: [['bearerAuth' => []]]`, a 401 (`#/components/responses/Unauthorized`) and, where a role or an owner is checked, a 403 (`Forbidden`).
14. Ownership rules live in services. The route passes the current user, `Flight::get('user')` (the token's `{id, email, first_name, last_name, role}`), as an argument to a `*_for_user` method (`InquiryService::get_by_id_for_user($id, $user)`); a service never calls `Flight::get` itself. `BaseService::check_owner()` lets an admin through and answers 403 for another user's row.
15. Logging only through `Logger::info()` / `Logger::error()` (`backend/utils/Logger.php`, files in `backend/logs/`). Request lines come from `RequestLogMiddleware`, 401/403/500 lines from the error handler in `index.php`; logins, registrations, failed logins and Nominatim results are logged by their services. Never log a password or a token. The token lifetime is `AuthService::TOKEN_LIFETIME` (24 h), a constant, not a config setting.
16. Frontend pages: each route with data has a page object in `frontend/js/pages/<route>-page.js` with `init(params)`; it is listed in the `PAGES` map in `app.js` and loaded in `index.html` before `app.js`. Every value from the API reaches the page through `Utils.escape()` or jQuery `.text()`/`.val()`, never as raw HTML. Event handlers are bound to elements inside the view (the view is replaced on every navigation), never to `document` or `#app`, so they don't pile up. Modals have no `fade` class, so `hide()` works at once and the router can close an open modal before it replaces the view. The role classes `guest-only`, `user-only` and `admin-only` work in the navbar and inside views (the home page's "Create an account" box is `guest-only`); `updateNav()` toggles them after each view is loaded. The router's guards and these classes are only for comfort: the backend decides with 401/403.
17. Deployment: `Dockerfile` copies `config.example.php` to `config.php`, so on the server every setting comes from an environment variable. A new setting must be read with `get_env()` in the template, and listed in the README's "Deployment" table if the server needs it. `database/import.php` runs before every start and must never touch a database that already has tables (`stanplus.sql` starts with `DROP TABLE`); a schema change therefore does not reach the live database by itself. PHP is behind an HTTPS proxy: check `X-Forwarded-Proto`, not only `$_SERVER['HTTPS']`.

## Folder structure

```
Dockerfile          image for Railway; .dockerignore keeps config.php, logs and vendor out of it
backend/index.php   front controller: services, routes, error handlers
backend/server.php  router for php -S (.htaccess does the same under Apache)
backend/config      config.example.php, config.php (ignored)
backend/dao         BaseDao.php, <Entity>Dao.php, test_dao.php (CLI only)
backend/services    BaseService.php, <Entity>Service.php, AuthService.php, NominatimService.php, test_services.php (CLI only)
backend/routes      <entity>_routes.php, test_routes.php (CLI only, needs the running server)
backend/utils       Validator.php, Logger.php, exceptions.php
backend/public/v1/docs  index.html (Swagger UI), swagger.php, doc_setup.php, paths/<Entity>Paths.php
backend/middleware  AuthMiddleware.php (401), RoleMiddleware.php (403), RequestLogMiddleware.php (info.log)
backend/logs        info.log, error.log (ignored)
backend/vendor      Composer libraries (ignored)
frontend/index.html SPA shell
frontend/views      one HTML file per page (kebab-case)
frontend/js         constants.js, utils.js, auth.js, rest-client.js, app.js (router, guards, navbar)
frontend/js/pages   <route>-page.js, one page object per view with data
frontend/css        style.css
frontend/assets/img hero.jpg, about-story.jpg, headers/<page>.jpg, apartments/<apartment>-<n>.jpg (Unsplash photos; apartment photos named as in stanplus.sql; credits in README)
database            stanplus.sql (schema + sample data), import.php (CLI only, imports it into an empty database)
docs                ERD.md, AI_LOG.md
```

## Naming conventions

- Database: tables and columns in `snake_case`, tables in plural (`apartments`, `apartment_images`).
- PHP classes: `PascalCase` (`ApartmentDao`, `ApartmentService`); methods and variables `snake_case`, as in the course lectures (`get_by_id`, `$table_name`).
- REST routes: plural nouns, lowercase (`GET /apartments`, `GET /apartments/@id:[0-9]+`, `POST /apartments`, `PUT /apartments/@id:[0-9]+`, `DELETE /apartments/@id:[0-9]+`). Ids only match digits; filters go in the query string (`/inquiries?user_id=3`); an action on a resource gets a sub-path (`PUT /inquiries/@id/reply`). A `DELETE` answers 200 with `{"message": "<Entity> deleted."}`.
- Service names in Flight: `<entity>_service`; OpenAPI paths use `{id}` where Flight uses `@id:[0-9]+`.
- Frontend view files: `kebab-case.html`, route name = file name (`#admin-apartments` → `views/admin-apartments.html`).
- JavaScript: `camelCase` for variables and functions.

## Database and tests

- `database/stanplus.sql` is the source of truth for the schema; when the schema changes, update it and `docs/ERD.md` together. Re-importing it resets the database to the sample data.
- After changing a DAO, run `php backend/dao/test_dao.php` from the project root; it must end with `All checks passed.` Add a check for every new DAO method.
- After changing a service, run `php backend/services/test_services.php`; after changing a route or its documentation, start the server and run `php backend/routes/test_routes.php`. Both must end with `All checks passed.` Add a check for every new rule and endpoint. Tests never call the real Nominatim from `test_services.php` (use the fake or the unreachable address).
- Test scripts add their own rows and delete them again; the last check confirms the sample data (6 users, 5 cities, 8 apartments, 16 images, 6 inquiries, 3 favorites) is unchanged. A test that changes or deletes data only uses rows it created itself (or ids like 999999 that don't exist), never sample rows, so a failing run can't destroy the sample data. `test_routes.php` logs in with the test accounts (`login()`) and sends the token with protected requests.
- `test_services.php` points `Logger` to the temp folder, so the real logs only hold real requests.
- The frontend has no test script in the repo. During Milestone 4 a Playwright script outside the repo clicked through every page as guest, user and admin; after changing the frontend, check the changed pages in the browser as each role.

## Rules for the AI

- Do not add frameworks or libraries that are not listed above without asking.
- Do not introduce a frontend framework (React, Vue, etc.) or a build step.
- Keep functions short and add a brief comment where the intent isn't obvious.
- Do not put real secrets in any committed file.
- When unsure about a requirement, ask instead of guessing.
