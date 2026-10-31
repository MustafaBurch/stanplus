<?php
require_once __DIR__ . '/BaseDao.php';

class CityDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct("cities", ["name", "postal_code", "region"]);
    }

    // Admin cities table: every city with the number of its apartments
    public function get_all_with_apartment_count()
    {
        return $this->query(
            "SELECT c.id, c.name, c.postal_code, c.region, COUNT(a.id) AS apartment_count
             FROM cities c
             LEFT JOIN apartments a ON a.city_id = c.id
             GROUP BY c.id, c.name, c.postal_code, c.region
             ORDER BY c.name"
        );
    }

    public function get_by_name($name)
    {
        return $this->query_unique("SELECT * FROM cities WHERE name = :name", ["name" => $name]);
    }
}
