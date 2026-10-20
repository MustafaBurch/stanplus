# AGENTS.md – context for AI coding assistants

## Project

StanPlus is the single-page website of StanPlus d.o.o., one real estate company that builds and sells its own apartments in Bosnia and Herzegovina (Sarajevo, Mostar, Tuzla, Banja Luka, Zenica). It is not a marketplace or agency: visitors browse the company's apartments and send inquiries to the company; company staff (admin role) manage apartments, cities, users and inquiries. Prices are in KM. It is a university project (IT 2001 – Web Programming, IBU). The author must be able to explain every line of code at the defense, so prefer simple, readable code over clever code.

## Technology stack

- Backend: PHP 8, FlightPHP, PDO, MySQL, firebase/php-jwt
- Frontend: plain HTML, CSS, JavaScript, Bootstrap 5, Bootstrap Icons, Leaflet
- API documentation: OpenAPI (swagger-php annotations) + Swagger UI
- External API: OpenStreetMap Nominatim (geocoding apartment addresses)

## Architecture rules

1. Backend and frontend code are never mixed. The backend returns JSON only; no PHP inside HTML.
2. Backend layers: `routes` → `services` → `dao`. Routes never call DAOs directly. Only services call DAOs.
3. Every DAO extends `BaseDao`, which holds the reusable CRUD methods. All SQL uses PDO prepared statements; never concatenate user input into SQL.
4. Middleware is registered once in FlightPHP and reused; never copy auth or role checks into individual routes.
5. Error responses are JSON (`{"error": "message"}`) and never expose stack traces, SQL or file paths.
6. Secrets (DB credentials, JWT secret, API settings) are read only from `backend/config/config.php`, which is not committed. When adding a new setting, also add it to `config.example.php`.
7. Frontend is a SPA: navigation uses the hash router in `frontend/js/app.js`; views are HTML files in `frontend/views/`. No full page reloads.
8. From Milestone 5: only files in `frontend/js/services/` make AJAX calls; view scripts call services.
9. External API calls always have a timeout, handle errors, log failures to the error log and let the app keep working.

## Folder structure

```
backend/config      config.example.php, config.php (ignored)
backend/dao         BaseDao.php, <Entity>Dao.php
backend/services    BaseService.php, <Entity>Service.php
backend/routes      <entity>_routes.php
backend/middleware  AuthMiddleware.php, RoleMiddleware.php, ...
backend/logs        info.log, error.log (ignored)
frontend/index.html SPA shell
frontend/views      one HTML file per page (kebab-case)
frontend/js         app.js (router), later services/ and views/
frontend/css        style.css
docs                ERD.md, AI_LOG.md
```

## Naming conventions

- Database: tables and columns in `snake_case`, tables in plural (`apartments`, `apartment_images`).
- PHP classes: `PascalCase` (`ApartmentDao`, `ApartmentService`); methods `camelCase`.
- REST routes: plural nouns, lowercase (`GET /apartments`, `GET /apartments/@id`, `POST /apartments`, `PUT /apartments/@id`, `DELETE /apartments/@id`).
- Frontend view files: `kebab-case.html`, route name = file name (`#admin-apartments` → `views/admin-apartments.html`).
- JavaScript: `camelCase` for variables and functions.

## Rules for the AI

- Do not add frameworks or libraries that are not listed above without asking.
- Do not introduce a frontend framework (React, Vue, etc.) or a build step.
- Keep functions short and add a brief comment where the intent isn't obvious.
- Do not put real secrets in any committed file.
- When unsure about a requirement, ask instead of guessing.
