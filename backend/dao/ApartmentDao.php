<?php
require_once __DIR__ . '/BaseDao.php';

class ApartmentDao extends BaseDao
{
    // Apartment + city name + main image in one query (no extra query per apartment)
    private const SELECT = "
        SELECT a.*, c.name AS city_name, i.image_url AS primary_image
        FROM apartments a
        JOIN cities c ON c.id = a.city_id
        LEFT JOIN apartment_images i ON i.apartment_id = a.id AND i.is_primary = TRUE";

    // Allowed sort orders. ORDER BY can't use placeholders, so the user picks a key
    // and only SQL from this list is ever used.
    private const SORTS = [
        "newest"     => "a.created_at DESC",
        "price_asc"  => "a.price ASC",
        "price_desc" => "a.price DESC",
        "area_desc"  => "a.area_m2 DESC",
    ];

    public function __construct()
    {
        parent::__construct("apartments", [
            "title", "description", "price", "area_m2", "rooms", "floor", "year_built",
            "address", "latitude", "longitude", "status", "city_id", "created_by",
        ]);
    }

    // Overrides: add the city name and the main image
    public function get_all()
    {
        return $this->query(self::SELECT . " ORDER BY a.created_at DESC");
    }

    public function get_by_id($id)
    {
        return $this->query_unique(self::SELECT . " WHERE a.id = :id", ["id" => $id]);
    }

    // Filter bar of the apartments page. Every filter is optional:
    // ["city_id" => 1, "min_price" => 100000, "max_price" => 200000, "rooms" => 2,
    //  "status" => "available", "sort" => "price_asc"]
    public function search($filters)
    {
        $where = [];
        $params = [];

        if (!empty($filters["city_id"])) {
            $where[] = "a.city_id = :city_id";
            $params["city_id"] = $filters["city_id"];
        }
        if (!empty($filters["min_price"])) {
            $where[] = "a.price >= :min_price";
            $params["min_price"] = $filters["min_price"];
        }
        if (!empty($filters["max_price"])) {
            $where[] = "a.price <= :max_price";
            $params["max_price"] = $filters["max_price"];
        }
        if (!empty($filters["rooms"])) {
            $where[] = "a.rooms = :rooms";
            $params["rooms"] = $filters["rooms"];
        }
        if (!empty($filters["status"])) {
            $where[] = "a.status = :status";
            $params["status"] = $filters["status"];
        }

        $sql = self::SELECT;
        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        // Unknown sort keys fall back to "newest"
        $sort = self::SORTS[$filters["sort"] ?? "newest"] ?? self::SORTS["newest"];
        return $this->query($sql . " ORDER BY " . $sort, $params);
    }

    // Home page: the newest available apartments
    public function get_featured($limit = 3)
    {
        return $this->query(
            self::SELECT . " WHERE a.status = 'available' ORDER BY a.created_at DESC LIMIT :limit",
            ["limit" => $limit]
        );
    }

    // Saves the coordinates that Nominatim returns for the address (Milestone 3)
    public function update_coordinates($id, $latitude, $longitude)
    {
        return $this->update(["latitude" => $latitude, "longitude" => $longitude], $id);
    }

    // Admin dashboard: [["status" => "available", "total" => 5], ...]
    public function count_by_status()
    {
        return $this->query("SELECT status, COUNT(*) AS total FROM apartments GROUP BY status");
    }

    // A city that still has apartments cannot be deleted
    public function count_by_city($city_id)
    {
        return (int) $this->query_unique(
            "SELECT COUNT(*) AS total FROM apartments WHERE city_id = :city_id",
            ["city_id" => $city_id]
        )["total"];
    }
}
