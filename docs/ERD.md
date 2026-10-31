# StanPlus – ERD (Milestone 2)

The database is created by [`database/stanplus.sql`](../database/stanplus.sql) (MySQL 8 / MariaDB 10.4, InnoDB, utf8mb4); this diagram matches that file.
GitHub renders the diagram below automatically. You can also paste it into https://mermaid.live to export a PNG.

```mermaid
erDiagram
    USERS |o--o{ APARTMENTS : "creates"
    CITIES ||--o{ APARTMENTS : "contains"
    APARTMENTS ||--o{ APARTMENT_IMAGES : "has"
    USERS ||--o{ INQUIRIES : "sends"
    APARTMENTS ||--o{ INQUIRIES : "receives"
    USERS ||--o{ FAVORITES : "saves"
    APARTMENTS ||--o{ FAVORITES : "is saved in"

    USERS {
        int id PK
        varchar first_name
        varchar last_name
        varchar email UK
        varchar password_hash "bcrypt"
        varchar phone "nullable"
        enum role "admin, user (default user)"
        datetime created_at
    }

    CITIES {
        int id PK
        varchar name UK
        varchar postal_code
        varchar region
    }

    APARTMENTS {
        int id PK
        varchar title
        text description
        decimal price
        decimal area_m2
        int rooms
        int floor
        int year_built
        varchar address
        decimal latitude "from Nominatim, nullable"
        decimal longitude "from Nominatim, nullable"
        enum status "available, reserved, sold"
        int city_id FK
        int created_by FK "nullable"
        datetime created_at
    }

    APARTMENT_IMAGES {
        int id PK
        int apartment_id FK
        varchar image_url
        boolean is_primary
    }

    INQUIRIES {
        int id PK
        int user_id FK
        int apartment_id FK
        text message
        text admin_reply "nullable"
        enum status "new, answered, closed"
        datetime created_at
    }

    FAVORITES {
        int id PK
        int user_id FK
        int apartment_id FK
        datetime created_at
    }
```

## Foreign keys and delete rules

| Foreign key | References | On delete | Meaning |
|---|---|---|---|
| `apartments.city_id` | `cities.id` | `RESTRICT` | A city that still has apartments cannot be deleted. |
| `apartments.created_by` | `users.id` | `SET NULL` | Deleting a staff account keeps its apartments. |
| `apartment_images.apartment_id` | `apartments.id` | `CASCADE` | Deleting an apartment deletes its images. |
| `inquiries.user_id` | `users.id` | `CASCADE` | Deleting a user deletes their inquiries. |
| `inquiries.apartment_id` | `apartments.id` | `CASCADE` | Deleting an apartment deletes its inquiries. |
| `favorites.user_id` | `users.id` | `CASCADE` | Deleting a user deletes their favorites. |
| `favorites.apartment_id` | `apartments.id` | `CASCADE` | Deleting an apartment removes it from favorites. |

## Other constraints

- `users.email` and `cities.name` are unique.
- `favorites` has a unique key on (`user_id`, `apartment_id`), so the same apartment can't be saved twice.
- `latitude` / `longitude` are nullable: if the external API fails, the apartment is still saved.
- Columns with a default: `users.role` = `user`, `apartments.status` = `available`, `inquiries.status` = `new`, `apartment_images.is_primary` = `FALSE`, every `created_at` = the current time.
