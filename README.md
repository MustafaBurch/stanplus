# StanPlus – company website for apartment sales

StanPlus is the website of **StanPlus d.o.o.**, a real estate company that builds and sells its own apartments in Bosnia and Herzegovina (Sarajevo, Mostar, Tuzla, Banja Luka and Zenica). It is a single-page web application: visitors browse the company's apartments, filter them by city, price, number of rooms and status, open a detail page with the apartment's location on a map, save favorites and send inquiries directly to the company. Company staff (admins) manage the apartments, cities, users and incoming inquiries. There are no agents or third-party listings – every apartment on the site belongs to StanPlus d.o.o. Prices are in KM (BAM).

Project for IT 2001 – Web Programming, International Burch University.

> Status: **Milestone 1** – project structure, static SPA frontend, draft ERD.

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

The draft ERD is in [`docs/ERD.md`](docs/ERD.md).

## Roles

| Role | Can do |
|---|---|
| **admin** (company staff) | Full CRUD on apartments, images, cities, users and inquiries; answers inquiries; sees the admin dashboard |
| **user** (customer) | Browses and filters apartments, saves favorites, sends inquiries and sees their status, edits own profile |

Test accounts will be added in Milestone 4/5.

## External API

**OpenStreetMap Nominatim** (geocoding). When an admin saves an apartment, the backend sends the address to Nominatim and stores the returned latitude/longitude. The apartment detail page shows the location on a map (Leaflet + OpenStreetMap tiles). If Nominatim is unavailable, the apartment is still saved without coordinates, the failure is written to the error log, and the detail page shows the address without a map.

## Folder structure

```
backend/
  config/        config.example.php (real config.php is not committed)
  dao/           data access objects (PDO)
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
docs/            ERD, AI log
```

## Running locally

The SPA loads views with `fetch`, so it must be served over HTTP (opening `index.html` directly from disk will not work):

```bash
cd frontend
php -S localhost:8000
```

Then open http://localhost:8000. Alternatively, put the project in XAMPP's `htdocs` folder.

Database import and configuration steps will be added in Milestone 2.

## Links

- Swagger documentation: _added in Milestone 3_
- Deployed application: _added in Milestone 5_
