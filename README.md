# StanPlus – company website for apartment sales

StanPlus is the website of **StanPlus d.o.o.**, a real estate company that builds and sells its own apartments in Bosnia and Herzegovina (Sarajevo, Mostar, Tuzla, Banja Luka and Zenica). It is a single-page web application: visitors browse the company's apartments, filter them by city, price, number of rooms and status, open a detail page with the apartment's location on a map, save favorites and send inquiries directly to the company. Company staff (admins) manage the apartments, cities, users and incoming inquiries. There are no agents or third-party listings – every apartment on the site belongs to StanPlus d.o.o. Prices are in KM (BAM).

Project for IT 2001 – Web Programming, International Burch University.

> Status: **Milestone 2** – MySQL database with sample data (`database/stanplus.sql`) and the DAO layer (`backend/dao/`). The frontend is still static (connected in Milestone 4).

## Technology stack

- **Frontend:** HTML, CSS, JavaScript (SPA with hash routing), Bootstrap 5, Bootstrap Icons, Leaflet (map, from M3/M4)
- **Backend:** PHP, FlightPHP (REST API), PDO
- **Database:** MySQL
- **Auth:** JWT
- **API docs:** OpenAPI / Swagger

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

**OpenStreetMap Nominatim** (geocoding). When an admin saves an apartment, the backend sends the address to Nominatim and stores the returned latitude/longitude. The apartment detail page shows the location on a map (Leaflet + OpenStreetMap tiles). If Nominatim is unavailable, the apartment is still saved without coordinates, the failure is written to the error log, and the detail page shows the address without a map.

## Folder structure

```
backend/
  config/        config.example.php (real config.php is not committed)
  dao/           BaseDao + one DAO per table (PDO), test_dao.php
  logs/          info.log, error.log (not committed)
  middleware/    auth, role check, request logging, error handling
  routes/        FlightPHP routes
  services/      business logic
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

Requirements: PHP 8 with `pdo_mysql` and MySQL 8 / MariaDB 10.4+. [XAMPP](https://www.apachefriends.org) includes all of them. On macOS, XAMPP's `php` and `mysql` are in `/Applications/XAMPP/xamppfiles/bin/` (use the full path, or add that folder to your `PATH`).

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

**3. Check the DAO layer.** From the project root:

```bash
php backend/dao/test_dao.php
```

It tests CRUD and the delete rules for every DAO on its own test rows (the sample data stays the same) and ends with `All checks passed.`

**4. Frontend.** The SPA loads views with `fetch`, so it must be served over HTTP (opening `index.html` directly from disk will not work):

```bash
cd frontend
php -S localhost:8000
```

Then open http://localhost:8000. Alternatively, put the project in XAMPP's `htdocs` folder.

## Links

- Swagger documentation: _added in Milestone 3_
- Deployed application: _added in Milestone 5_
