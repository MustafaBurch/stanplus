# StanPlus – draft ERD (Milestone 1)

GitHub renders the diagram below automatically. You can also paste it into https://mermaid.live to export a PNG.

```mermaid
erDiagram
    USERS ||--o{ APARTMENTS : "creates"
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
        varchar password_hash
        varchar phone
        enum role "admin, user"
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
        decimal latitude "from Nominatim"
        decimal longitude "from Nominatim"
        enum status "available, reserved, sold"
        int city_id FK
        int created_by FK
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
        text admin_reply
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

## Notes

- `favorites` has a unique key on (`user_id`, `apartment_id`) so the same apartment can't be saved twice.
- Deleting an apartment deletes its images, inquiries and favorites (`ON DELETE CASCADE`).
- Deleting a city that still has apartments is blocked (`ON DELETE RESTRICT`).
- `latitude` / `longitude` are nullable: if the external API fails, the apartment is still saved.
