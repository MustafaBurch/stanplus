# AGENTS.md – context for AI coding assistants

## Project

StanPlus is the single-page website of StanPlus d.o.o., one real estate company that builds and sells its own apartments in Bosnia and Herzegovina (Sarajevo, Mostar, Tuzla, Banja Luka, Zenica). It is not a marketplace or agency: visitors browse the company's apartments and send inquiries to the company; company staff (admin role) manage apartments, cities, users and inquiries. Prices are in KM. It is a university project (IT 2001 – Web Programming, IBU). The author must be able to explain every line of code at the defense, so prefer simple, readable code over clever code.

## Technology stack

- Backend: PHP 8.2+, FlightPHP 3, PDO, MySQL, firebase/php-jwt; libraries via Composer (`backend/composer.json`, `config.platform.php` = 8.2.0, so the code must stay PHP 8.2 compatible)
- Local development: the backend runs with Homebrew PHP (8.5) and its built-in server: `php -S localhost:8000 backend/server.php` from the project root. XAMPP provides the database (MariaDB 10.4); XAMPP's PHP 8.0 is too old for swagger-php 6, never use it for the backend. SQL must work on both MySQL 8 and MariaDB 10.4: use `utf8mb4_unicode_ci`, no MySQL-8-only features.
- Frontend: plain HTML, CSS, JavaScript, Bootstrap 5, Bootstrap Icons, Leaflet
- API documentation: OpenAPI (swagger-php 6, PHP attributes) + Swagger UI (from the jsDelivr CDN, pinned version)
- External API: OpenStreetMap Nominatim (geocoding apartment addresses)

## Architecture rules

1. Backend and frontend code are never mixed. The backend returns JSON only; no PHP inside HTML.
2. Backend layers: `routes` → `services` → `dao`. Routes never call DAOs directly. Only services call DAOs.
3. Every DAO extends `BaseDao`, which holds the shared PDO connection and the reusable CRUD methods (`get_all`, `get_by_id`, `count_all`, `add`, `update`, `delete`, transactions). A child DAO passes its table name and its writable columns; columns not in that whitelist are dropped.
   - All SQL uses PDO prepared statements (real ones: `ATTR_EMULATE_PREPARES` is off); never concatenate user input into SQL.
   - Table, column and sort names can't be placeholders: only use names from a fixed list in the code (e.g. `ApartmentDao::SORTS`).
   - `UserDao` never returns `password_hash`; only `get_by_email()` does, for login.
   - Writes that must happen together run in a transaction (`begin_transaction`, `commit`, `rollback`).
4. Middleware is registered once in FlightPHP and reused; never copy auth or role checks into individual routes.
5. Error responses are JSON (`{"error": "message"}`) and never expose stack traces, SQL or file paths.
6. Secrets (DB credentials, JWT secret, API settings) are read only from `backend/config/config.php`, which is not committed. When adding a new setting, also add it to `config.example.php`.
7. Frontend is a SPA: navigation uses the hash router in `frontend/js/app.js`; views are HTML files in `frontend/views/`. No full page reloads.
8. From Milestone 5: only files in `frontend/js/services/` make AJAX calls; view scripts call services.
9. External API calls always have a timeout, handle errors, log failures to the error log and let the app keep working.
10. Every service extends `BaseService`: it lists the fields a client may send (`$create_fields`, `$update_fields`; everything else is dropped) and puts its rules in `validate()`, using `Validator` for the common checks. A broken rule throws an exception from `backend/utils/exceptions.php` (`ValidationException` 400, `NotFoundException` 404, `ExternalServiceException` 503). Services never read HTTP input, never write SQL and never choose a status code themselves.
11. Fields the server owns are never taken from the client: ids, `created_at`, `password_hash` (the client sends `password`, the service hashes it), apartment coordinates and `created_by`, `is_primary` of images, an inquiry's `status` and `admin_reply` on create.
12. Services are registered once in `backend/index.php` (`Flight::register('apartment_service', 'ApartmentService')`) and used in routes as `Flight::apartment_service()`. A route reads its input, calls one service method and answers with `Flight::json()`; no rules, no SQL and no try/catch in routes. The error handler in `index.php` turns every exception into `{"error": "..."}` (anything that isn't an `HttpException` becomes a generic 500, details only in the error log).
13. Every route is documented in `backend/public/v1/docs/paths/<Entity>Paths.php` in the same commit, with every status it can return. Shared schemas live in `doc_setup.php`: `#[OA\Schema]` attributes go only on the `OpenApiSchemas` class (swagger-php drops schemas on a class that also carries `#[OA\Response]` or `#[OA\Parameter]`). `test_routes.php` checks that every `$ref` in the document exists.

## Folder structure

```
backend/index.php   front controller: services, routes, error handlers
backend/server.php  router for php -S (.htaccess does the same under Apache)
backend/config      config.example.php, config.php (ignored)
backend/dao         BaseDao.php, <Entity>Dao.php, test_dao.php (CLI only)
backend/services    BaseService.php, <Entity>Service.php, NominatimService.php, test_services.php (CLI only)
backend/routes      <entity>_routes.php, test_routes.php (CLI only, needs the running server)
backend/utils       Validator.php, exceptions.php
backend/public/v1/docs  index.html (Swagger UI), swagger.php, doc_setup.php, paths/<Entity>Paths.php
backend/middleware  AuthMiddleware.php, RoleMiddleware.php, ...
backend/logs        info.log, error.log (ignored)
backend/vendor      Composer libraries (ignored)
frontend/index.html SPA shell
frontend/views      one HTML file per page (kebab-case)
frontend/js         app.js (router), later services/ and views/
frontend/css        style.css
database            stanplus.sql (schema + sample data)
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
- Test scripts add their own rows and delete them again; the last check confirms the sample data (6 users, 5 cities, 8 apartments, 16 images, 6 inquiries, 3 favorites) is unchanged.

## Rules for the AI

- Do not add frameworks or libraries that are not listed above without asking.
- Do not introduce a frontend framework (React, Vue, etc.) or a build step.
- Keep functions short and add a brief comment where the intent isn't obvious.
- Do not put real secrets in any committed file.
- When unsure about a requirement, ask instead of guessing.
