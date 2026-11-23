# StanPlus – company website for apartment sales

StanPlus is the website of **StanPlus d.o.o.**, a real estate company that builds and sells its own apartments in Bosnia and Herzegovina (Sarajevo, Mostar, Tuzla, Banja Luka and Zenica). It is a single-page web application: visitors browse the company's apartments, filter them by city, price, number of rooms and status, open a detail page with the apartment's location on a map, save favorites and send inquiries directly to the company. Company staff (admins) manage the apartments, cities, users and incoming inquiries. There are no agents or third-party listings – every apartment on the site belongs to StanPlus d.o.o. Prices are in KM (BAM).

Project for IT 2001 – Web Programming, International Burch University.

> Status: **Milestone 3** – services with business rules, the REST API (FlightPHP) for all six entities, OpenAPI documentation in Swagger UI and the Nominatim geocoding endpoint. Login, roles and the connected frontend follow in Milestone 4; until then every API route is open.

## Technology stack

- **Frontend:** HTML, CSS, JavaScript (SPA with hash routing), Bootstrap 5, Bootstrap Icons, Leaflet (map, from M4)
- **Backend:** PHP 8.2+, FlightPHP 3 (REST API), PDO
- **Database:** MySQL / MariaDB
- **Auth:** JWT (Milestone 4)
- **API docs:** OpenAPI (swagger-php 6 attributes) + Swagger UI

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
| **admin** (company staff) | Full CRUD on apartments, images, cities, users and inquiries; answers inquiries; sees the admin dashboard |
| **user** (customer) | Browses and filters apartments, saves favorites, sends inquiries and sees their status, edits own profile |

Test accounts (in the sample data; logging in works from Milestone 4):

| Role | Email | Password |
|---|---|---|
| admin | `emir.kovacevic@stanplus.ba` | `Admin123!` |
| user | `amra.hodzic@example.com` | `User123!` |

All sample admins use `Admin123!` and all sample users use `User123!`.

## External API

**OpenStreetMap Nominatim** (geocoding, no API key). The frontend never calls Nominatim itself; the backend does (`backend/services/NominatimService.php`):

- **When an apartment is saved** (created, or its address or city changes), the backend looks up the address and stores the latitude/longitude. The apartment detail page shows the location on a map (Leaflet + OpenStreetMap tiles, Milestone 4).
- **`GET /geocode?address=Zagrebačka 12&city_id=1`** returns `{"latitude": 43.8498, "longitude": 18.3988, "display_name": "..."}`, so the admin form can show where an address is before saving.

Failures are handled: the request has a timeout (3 s to connect, 5 s in total, `NOMINATIM_TIMEOUT` in the config), the HTTP status and the JSON are checked, and the real reason is written to `backend/logs/error.log`. `/geocode` then answers **503** with a friendly message, while an apartment is still saved, just without coordinates (its page shows the address without a map). The rest of the API keeps working.

## API

All answers are JSON. Errors look like `{"error": "message"}` with the status **400** (invalid input or a broken rule), **404** (no such id or endpoint), **405** (the endpoint has no such method), **503** (Nominatim unavailable) or **500** (a server error; the details only go to the error log). A `PUT` may send only the fields to change.

| Entity | Endpoints |
|---|---|
| Cities | `GET /cities` · `GET /cities/{id}` · `POST /cities` · `PUT /cities/{id}` · `DELETE /cities/{id}` |
| Users | `GET /users` · `GET /users/{id}` · `POST /users` · `PUT /users/{id}` · `DELETE /users/{id}` |
| Apartments | `GET /apartments?city_id=&min_price=&max_price=&rooms=&status=&sort=` · `GET /apartments/featured` · `GET /apartments/{id}` · `POST /apartments` · `PUT /apartments/{id}` · `DELETE /apartments/{id}` |
| Apartment images | `GET /apartment-images?apartment_id=` · `GET /apartment-images/{id}` · `POST /apartment-images` · `PUT /apartment-images/{id}` · `PUT /apartment-images/{id}/primary` · `DELETE /apartment-images/{id}` |
| Inquiries | `GET /inquiries?user_id=` · `GET /inquiries/{id}` · `POST /inquiries` · `PUT /inquiries/{id}` · `PUT /inquiries/{id}/reply` · `DELETE /inquiries/{id}` |
| Favorites | `GET /favorites?user_id=` · `GET /favorites/{id}` · `POST /favorites` · `DELETE /favorites/{id}` |
| Geocoding | `GET /geocode?address=&city_id=` |

Favorites have no `PUT`: a favorite only links a user and an apartment, so there is nothing to edit; it is added or deleted.

Some business rules: a city that still has apartments can't be deleted; the last admin can't be deleted or made a normal user; passwords are stored only as hashes and never returned; nobody can send an inquiry about a sold apartment; an inquiry can be edited only while it is `new`; the first image of an apartment becomes its main image. The full description of every endpoint is in Swagger (see [Links](#links)).

## Folder structure

```
backend/
  index.php      front controller: registers the services and routes, JSON error handling
  server.php     router for PHP's built-in server (.htaccess does the same under Apache)
  composer.json  FlightPHP and swagger-php (vendor/ is not committed)
  config/        config.example.php (real config.php is not committed)
  dao/           BaseDao + one DAO per table (PDO), test_dao.php
  logs/          info.log, error.log (not committed)
  middleware/    auth, role check, request logging (Milestone 4)
  public/v1/docs Swagger UI (index.html), swagger.php, OpenAPI attributes (doc_setup.php, paths/)
  routes/        FlightPHP routes, test_routes.php
  services/      business logic (BaseService + one service per entity, NominatimService), test_services.php
  utils/         Validator, exceptions with an HTTP status
frontend/
  index.html     SPA shell
  css/           styles
  js/            router and (later) services/views logic
  views/         HTML templates loaded by the router
  assets/img/    static images
database/        stanplus.sql (schema + sample data)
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

Put your own contact in `NOMINATIM_USER_AGENT`: Nominatim's usage policy asks for an identifying User-Agent. (A `config.php` created before Milestone 3 also needs the new `NOMINATIM_URL` and `NOMINATIM_TIMEOUT` lines from the template.)

**3. Backend libraries.** From the project root:

```bash
cd backend && composer install && cd ..
```

**4. Start the server.** One PHP server, started from the project root, serves the frontend, the API and the API documentation:

```bash
php -S localhost:8000 backend/server.php
```

- Frontend: http://localhost:8000/frontend/
- API: http://localhost:8000/backend/ (e.g. http://localhost:8000/backend/apartments)
- Swagger UI: http://localhost:8000/backend/public/v1/docs/

"Try it out" in Swagger UI sends real requests, so it really changes the data; importing `database/stanplus.sql` again resets it. Under Apache (XAMPP's `htdocs` or a host), `backend/.htaccess` sends the API requests to `backend/index.php`.

**5. Tests.** From the project root (each script adds its own test rows, deletes them again, and ends with `All checks passed.`):

```bash
php backend/dao/test_dao.php            # DAO layer: CRUD and delete rules
php backend/services/test_services.php  # business rules, without HTTP (Nominatim is replaced by a fake)
php backend/routes/test_routes.php      # every endpoint over HTTP; the server from step 4 must be running
```

## Links

- Swagger documentation: http://localhost:8000/backend/public/v1/docs/ (local; the public link is added with the deployment in Milestone 5)
- Deployed application: _added in Milestone 5_
