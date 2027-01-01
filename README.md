# StanPlus – company website for apartment sales

StanPlus is the website of **StanPlus d.o.o.**, a real estate company that builds and sells its own apartments in Bosnia and Herzegovina (Sarajevo, Mostar, Tuzla, Banja Luka and Zenica). It is a single-page web application: visitors browse the company's apartments, filter them by city, price, number of rooms and status, open a detail page with the apartment's location on a map, save favorites and send inquiries directly to the company. Company staff (admins) manage the apartments, cities, users and incoming inquiries. There are no agents or third-party listings – every apartment on the site belongs to StanPlus d.o.o. Prices are in KM (BAM).

Project for IT 2001 – Web Programming, International Burch University.

> Status: **Milestone 5** – the application is deployed on Railway: https://stanplus-production.up.railway.app (see [Deployment](#deployment)).

## Technology stack

- **Frontend:** HTML, CSS, JavaScript (SPA with hash routing), jQuery 3.7.1 (AJAX), Bootstrap 5, Bootstrap Icons, Leaflet 1.9.4 (maps with OpenStreetMap tiles); all from a CDN, no build step
- **Backend:** PHP 8.2+, FlightPHP 3 (REST API), PDO
- **Database:** MySQL / MariaDB
- **Auth:** JWT (firebase/php-jwt, HS256), passwords hashed with `password_hash()`
- **API docs:** OpenAPI (swagger-php 6 attributes) + Swagger UI
- **Hosting:** Railway, with a Docker image (`Dockerfile`)

## Entities and relationships

| Entity | Description |
|---|---|
| `users` | Registered accounts with a role (`admin` or `user`) |
| `cities` | Cities where apartments are located |
| `apartments` | Apartments the company sells (price, area, rooms, floor, address, status, coordinates) |
| `apartment_images` | Images belonging to an apartment |
| `inquiries` | Messages that users send to the company about a specific apartment |
| `favorites` | Apartments a user has saved |

Relationships:

- one **city** has many **apartments**
- one **user** (admin) creates many **apartments**
- one **apartment** has many **apartment_images**
- one **user** sends many **inquiries**; one **apartment** receives many **inquiries**
- **users** and **apartments** are in a many-to-many relationship through **favorites**

The ERD, including the foreign keys and their delete rules, is in [`docs/ERD.md`](docs/ERD.md). The database itself (schema + sample data) is created by [`database/stanplus.sql`](database/stanplus.sql).

## Roles

| Role | Can do |
|---|---|
| **guest** (not logged in) | Browses and filters apartments, opens an apartment with its photos and map; registers or logs in |
| **user** (customer) | Everything a guest can, plus: saves favorites, sends inquiries and edits or deletes them while they are new, sees the company's replies, edits own profile and password. Only ever sees their **own** favorites and inquiries |
| **admin** (company staff) | Full CRUD on apartments, images, cities, users and inquiries; answers inquiries; sees the admin dashboard |

The frontend shows each role only its own menu items (the Admin menu only to admins), but that is just for comfort: the **backend** checks every request, so hiding a button is never the protection.

Test accounts (in the sample data):

| Role | Email | Password |
|---|---|---|
| admin | `emir.kovacevic@stanplus.ba` | `Admin123!` |
| user | `amra.hodzic@example.com` | `User123!` |

All sample admins use `Admin123!` and all sample users use `User123!`.

## Login, token and access

1. `POST /auth/login` with `{email, password}` (or `POST /auth/register`) answers `{token, user}`. The token is a JWT signed with `JWT_SECRET` (HS256); its payload holds the user's id, name, email and role and it **expires after 24 hours** (`AuthService::TOKEN_LIFETIME`).
2. The browser keeps the token in `localStorage` (`stanplus_token`); `frontend/js/rest-client.js` sends it with every request as `Authorization: Bearer <token>`.
3. On a protected route, `AuthMiddleware` checks the signature and the expiry and puts the user from the token into `Flight::set('user')`; no or a broken or expired token → **401**. On admin routes, `RoleMiddleware('admin')` then answers **403** to any other role. Ownership (a user's own inquiries and favorites) is checked in the services: another user's row → **403**, and `user_id` always comes from the token, never from the request.
4. In the browser a **401** deletes the token and opens the login page ("Your session has expired. Please log in again."); a **403** shows "You do not have permission to do this.".

The login is **stateless**: the server keeps no sessions, every request proves itself with its token. "Log out" deletes the token in the browser; a copied token would stay valid until it expires (there is no server-side blacklist, which is fine for this project).

## Logs

Both files are in `backend/logs/` (not committed). Passwords and tokens are never written.

- **`info.log`** – every request (method, URL, status, user and role, time), logins, registrations and successful Nominatim lookups:
  ```
  [2026-12-18 16:02:45] INFO GET /apartments/featured 200 user=- role=guest 1ms
  [2026-12-18 16:05:40] INFO Login: user=1 role=admin email=emir.kovacevic@stanplus.ba
  [2026-12-18 16:05:40] INFO Registration: user=28 email=reg.test@example.com
  [2026-12-18 16:37:43] INFO Nominatim: "Zagrebačka 12, Sarajevo" -> 43.8528990, 18.4035810 (459ms)
  ```
- **`error.log`** – failed logins, every 401 and 403, every 500 with the exception, the file and the line (the client only gets a generic message), and Nominatim failures with the real reason:
  ```
  [2026-12-18 16:05:40] ERROR Failed login: email=amra.hodzic@example.com
  [2026-12-18 16:05:40] ERROR POST /auth/login 401 user=- role=guest Invalid email or password.
  [2026-12-18 16:11:29] ERROR POST /cities 403 user=3 role=user You don't have permission to do this.
  [2026-12-18 16:20:01] ERROR GET /apartments 500 user=- role=guest PDOException: SQLSTATE[HY000] [2002] Connection refused (BaseDao.php:18)
  [2026-12-18 16:21:13] ERROR Nominatim: no answer (Operation timed out after 5001 milliseconds) for "Zagrebačka 12, Sarajevo"
  ```
  (The last two lines are examples of the format; the others are real lines from a test run.)

## External API

**OpenStreetMap Nominatim** (geocoding, no API key). The frontend never calls Nominatim itself; the backend does (`backend/services/NominatimService.php`):

- **When an apartment is saved** (created, or its address or city changes), the backend looks up the address and stores the latitude/longitude. **In the UI:** the apartment page shows the location on a Leaflet map with OpenStreetMap tiles and a marker, or "The exact location of this apartment is not available." when there are no coordinates.
- **`GET /geocode?address=Zagrebačka 12&city_id=1`** (admins) returns `{"latitude": 43.8498, "longitude": 18.3988, "display_name": "..."}`. **In the UI:** the "Find on map" button in the admin apartment form shows the full address Nominatim found and a small map, so the admin can check the address before saving.

Failures are handled: the request has a timeout (3 s to connect, 5 s in total, `NOMINATIM_TIMEOUT` in the config), the HTTP status and the JSON are checked, and the real reason is written to `backend/logs/error.log`. `/geocode` then answers **503** with a friendly message, while an apartment is still saved, just without coordinates (its page shows the address without a map). The rest of the API keeps working.

## API

All answers are JSON. Errors look like `{"error": "message"}` with the status **400** (invalid input or a broken rule), **401** (no token, or a broken or expired one), **403** (logged in, but not allowed), **404** (no such id or endpoint), **405** (the endpoint has no such method), **503** (Nominatim unavailable) or **500** (a server error; the details only go to the error log). A `PUT` may send only the fields to change.

Access: **public** = anyone; **logged in** = any valid token (a user only reaches their own rows, an admin all); **admin** = a token with the admin role.

| Entity | Public | Logged in | Admin |
|---|---|---|---|
| Auth | `POST /auth/register` · `POST /auth/login` | `GET /auth/me` · `PUT /auth/me` · `PUT /auth/me/password` | |
| Cities | `GET /cities` · `GET /cities/{id}` | | `POST /cities` · `PUT /cities/{id}` · `DELETE /cities/{id}` |
| Users | | | `GET /users` · `GET /users/{id}` · `POST /users` · `PUT /users/{id}` · `DELETE /users/{id}` |
| Apartments | `GET /apartments?city_id=&min_price=&max_price=&rooms=&status=&sort=` · `GET /apartments/featured` · `GET /apartments/{id}` | | `POST /apartments` · `PUT /apartments/{id}` · `DELETE /apartments/{id}` |
| Apartment images | `GET /apartment-images?apartment_id=` · `GET /apartment-images/{id}` | | `POST /apartment-images` · `PUT /apartment-images/{id}` · `PUT /apartment-images/{id}/primary` · `DELETE /apartment-images/{id}` |
| Inquiries | | `GET /inquiries` · `GET /inquiries/{id}` · `POST /inquiries` · `PUT /inquiries/{id}` · `DELETE /inquiries/{id}` (own) | `GET /inquiries?user_id=` (any user) · `PUT /inquiries/{id}/reply` |
| Favorites | | `GET /favorites` · `GET /favorites/{id}` · `POST /favorites` · `DELETE /favorites/{id}` (own) | `GET /favorites?user_id=` (any user) |
| Geocoding | | | `GET /geocode?address=&city_id=` |

`PUT /auth/me` answers with a new token (the name or email in the old one is out of date). In Swagger UI, "Authorize" takes a token from `POST /auth/login` for the protected routes.

Favorites have no `PUT`: a favorite only links a user and an apartment, so there is nothing to edit; it is added or deleted.

Some business rules: a city that still has apartments can't be deleted; the last admin can't be deleted or made a normal user; passwords are stored only as hashes and never returned; nobody can send an inquiry about a sold apartment; an inquiry can be edited only while it is `new`; the first image of an apartment becomes its main image. The full description of every endpoint is in Swagger (see [Links](#links)).

## Folder structure

```
Dockerfile       image for the hosting platform (see Deployment)
.dockerignore    files that never go into the image (config.php, logs, vendor, .git)
backend/
  index.php      front controller: registers the services and routes, JSON error handling
  server.php     router for PHP's built-in server (.htaccess does the same under Apache)
  composer.json  FlightPHP and swagger-php (vendor/ is not committed)
  config/        config.example.php (real config.php is not committed)
  dao/           BaseDao + one DAO per table (PDO), test_dao.php
  logs/          info.log, error.log (not committed)
  middleware/    AuthMiddleware (401), RoleMiddleware (403), RequestLogMiddleware (info.log)
  public/v1/docs Swagger UI (index.html), swagger.php, OpenAPI attributes (doc_setup.php, paths/)
  routes/        FlightPHP routes, test_routes.php
  services/      business logic (BaseService + one service per entity, AuthService, NominatimService), test_services.php
  utils/         Validator, Logger, exceptions with an HTTP status
frontend/
  index.html     SPA shell (navbar, toasts, the scripts)
  css/           styles
  js/            constants.js (API address), utils.js (escaping, prices, toasts, apartment card),
                 auth.js (the token), rest-client.js (the only place with $.ajax), app.js (router, guards, navbar)
  js/pages/      one script per page with init(), e.g. apartment-page.js, admin-users-page.js
  views/         HTML templates loaded by the router
  assets/img/    photos (see Photos): hero.jpg, about-story.jpg, headers/<page>.jpg, apartments/<apartment>-<n>.jpg
database/        stanplus.sql (schema + sample data), import.php (imports it into an empty database)
docs/            ERD, AI log
```

## Running locally

Requirements: **PHP 8.2+** with `pdo_mysql` and `curl`, [Composer](https://getcomposer.org), and MySQL 8 / MariaDB 10.4+. The database can come from [XAMPP](https://www.apachefriends.org) (its `mysql` is in `/Applications/XAMPP/xamppfiles/bin/` on macOS). XAMPP for macOS ships PHP 8.0, which is too old for swagger-php 6, so on macOS the backend runs with Homebrew's PHP: `brew install php composer`, then check `php -v` (8.2 or newer).

**1. Database.** Start MySQL (XAMPP control panel), then import the schema and sample data:

- phpMyAdmin (http://localhost/phpmyadmin): *New* → database name `stanplus`, collation `utf8mb4_unicode_ci` → *Create* → *Import* → choose `database/stanplus.sql` → *Import*.
- or the terminal, from the project root:

  ```bash
  mysql -u root -e "CREATE DATABASE stanplus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  mysql -u root stanplus < database/stanplus.sql
  ```

Importing the file again resets the database to the sample data.

**2. Configuration.** Copy the template and change the values if your MySQL user or password differ from XAMPP's defaults (`root`, empty password):

```bash
cp backend/config/config.example.php backend/config/config.php
```

Put your own contact in `NOMINATIM_USER_AGENT`: Nominatim's usage policy asks for an identifying User-Agent. Set `JWT_SECRET` to a long random string of **at least 32 characters** (php-jwt refuses shorter keys for HS256), e.g. the output of `php -r "echo bin2hex(random_bytes(32));"`. (A `config.php` created before Milestone 3 also needs the `NOMINATIM_URL` and `NOMINATIM_TIMEOUT` lines from the template.)

**3. Backend libraries.** From the project root:

```bash
cd backend && composer install && cd ..
```

**4. Start the server.** One PHP server, started from the project root, serves the frontend, the API and the API documentation:

```bash
php -S localhost:8000 backend/server.php
```

- Frontend: http://localhost:8000/frontend/ (log in with one of the test accounts above)
- API: http://localhost:8000/backend/ (e.g. http://localhost:8000/backend/apartments)
- Swagger UI: http://localhost:8000/backend/public/v1/docs/

"Try it out" in Swagger UI sends real requests, so it really changes the data; importing `database/stanplus.sql` again resets it. Under Apache (XAMPP's `htdocs` or a host), `backend/.htaccess` sends the API requests to `backend/index.php`.

**5. Tests.** From the project root (each script adds its own test rows, deletes them again, and ends with `All checks passed.`):

```bash
php backend/dao/test_dao.php            # DAO layer: CRUD and delete rules
php backend/services/test_services.php  # business rules, without HTTP (Nominatim is replaced by a fake)
php backend/routes/test_routes.php      # every endpoint over HTTP, incl. 401/403 and ownership; needs the server from step 4
```

## Deployment

The application runs on [Railway](https://railway.app) as one Docker container plus a MySQL database. As in local development, one PHP server with `backend/server.php` serves the frontend, the API and Swagger, so they share one address.

**The image** (`Dockerfile`): PHP 8.2 with `pdo_mysql`, the Composer libraries from `composer.lock`, the project's files, and `config.example.php` copied to `config.php`. The template reads every value from environment variables, so there is no secret in the image or in the repository.

**Environment variables**, set in the hosting platform:

| Variable | Value |
|---|---|
| `JWT_SECRET` | a long random string, at least 32 characters; without it the container refuses to start |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | the connection to the MySQL database |
| `NOMINATIM_USER_AGENT` | your own contact, as in the local configuration |
| `PORT` | the port the server listens on (8000 if it is not set) |

**Every start of the container:**

1. checks that `JWT_SECRET` is set;
2. runs `database/import.php`, which imports `stanplus.sql` only if the database has no tables, so a new deployment never overwrites existing data;
3. starts the PHP server with 4 workers (`PHP_CLI_SERVER_WORKERS`), so one slow request doesn't block the others.

HTTPS ends at the platform's proxy, which tells PHP about it in the `X-Forwarded-Proto` header; `swagger.php` uses it, so "Try it out" calls the `https://` address. `info.log` and `error.log` are written inside the container.

## Photos

The sample apartment photos (`frontend/assets/img/apartments/`), the building photo on the home page and the login/register pages (`hero.jpg`), the photo on the About page (`about-story.jpg`) and the photos in the page headers (`headers/`) are free photos from [Unsplash](https://unsplash.com), used under the [Unsplash License](https://unsplash.com/license). They only illustrate the sample apartments; they are not photos of real StanPlus buildings. Each apartment photo has the name `database/stanplus.sql` already stores, so the database didn't change. If an apartment photo is missing, the page shows a blue placeholder instead.

| File | Original photo |
|------|----------------|
| `hero.jpg` | <https://images.unsplash.com/photo-1545324418-cc1a3fa10c00> |
| `headers/apartments.jpg` | <https://images.unsplash.com/photo-1460317442991-0ec209397118> |
| `headers/about.jpg` | <https://images.unsplash.com/photo-1600047509807-ba8f99d2cdde> |
| `headers/contact.jpg` | <https://images.unsplash.com/photo-1574362848149-11496d93a7c7> |
| `headers/favorites.jpg` | <https://images.unsplash.com/photo-1502672260266-1c1ef2d93688> |
| `headers/inquiries.jpg` | <https://images.unsplash.com/photo-1536376072261-38c75010e6c9> |
| `headers/profile.jpg` | <https://images.unsplash.com/photo-1600121848594-d8644e57abab> |
| `about-story.jpg` | <https://images.unsplash.com/photo-1600585154526-990dced4db0d> |
| `apartments/1-1.jpg` | <https://images.unsplash.com/photo-1493809842364-78817add7ffb> |
| `apartments/1-2.jpg` | <https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf> |
| `apartments/2-1.jpg` | <https://images.unsplash.com/photo-1600607687939-ce8a6c25118c> |
| `apartments/2-2.jpg` | <https://images.unsplash.com/photo-1507089947368-19c1da9775ae> |
| `apartments/3-1.jpg` | <https://images.unsplash.com/photo-1522708323590-d24dbb6b0267> |
| `apartments/3-2.jpg` | <https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af> |
| `apartments/4-1.jpg` | <https://images.unsplash.com/photo-1560448204-e02f11c3d0e2> |
| `apartments/4-2.jpg` | <https://images.unsplash.com/photo-1631049307264-da0ec9d70304> |
| `apartments/5-1.jpg` | <https://images.unsplash.com/photo-1554995207-c18c203602cb> |
| `apartments/5-2.jpg` | <https://images.unsplash.com/photo-1484154218962-a197022b5858> |
| `apartments/6-1.jpg` | <https://images.unsplash.com/photo-1540518614846-7eded433c457> |
| `apartments/6-2.jpg` | <https://images.unsplash.com/photo-1600210492486-724fe5c67fb0> |
| `apartments/7-1.jpg` | <https://images.unsplash.com/photo-1484101403633-562f891dc89a> |
| `apartments/7-2.jpg` | <https://images.unsplash.com/photo-1513694203232-719a280e022f> |
| `apartments/8-1.jpg` | <https://images.unsplash.com/photo-1567767292278-a4f21aa2d36e> |
| `apartments/8-2.jpg` | <https://images.unsplash.com/photo-1505693416388-ac5ce068fe85> |

## Links

- Swagger documentation: https://stanplus-production.up.railway.app/backend/public/v1/docs/ (local: http://localhost:8000/backend/public/v1/docs/)
- Deployed application: https://stanplus-production.up.railway.app
