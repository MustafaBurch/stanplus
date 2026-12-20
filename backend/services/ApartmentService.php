<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/ApartmentDao.php';
require_once __DIR__ . '/../dao/CityDao.php';
require_once __DIR__ . '/NominatimService.php';

class ApartmentService extends BaseService
{
    // latitude, longitude and created_by are not in these lists: the server sets them
    protected $create_fields = ["title", "description", "price", "area_m2", "rooms", "floor", "year_built", "address", "status", "city_id"];
    protected $update_fields = ["title", "description", "price", "area_m2", "rooms", "floor", "year_built", "address", "status", "city_id"];
    private const STATUSES = ["available", "reserved", "sold"];
    private $city_dao;
    private $nominatim;

    public function __construct($dao = new ApartmentDao(), $city_dao = new CityDao(), $nominatim = new NominatimService())
    {
        parent::__construct($dao, "Apartment");
        $this->city_dao = $city_dao;
        $this->nominatim = $nominatim;
    }

    // A new apartment remembers which admin saved it ($user from the token)
    public function add_for_user($data, $user)
    {
        return $this->add($data, ["created_by" => $user["id"]]);
    }

    // GET /geocode: the location of an address, e.g. to check it in the admin form before saving.
    // 400 for a missing address or city, 404 if Nominatim finds nothing, 503 if it is down.
    public function find_location($address, $city_id)
    {
        $query = $this->clean(["address" => $address, "city_id" => $city_id], ["address", "city_id"]);
        Validator::required($query, ["address", "city_id"]);
        Validator::length($query["address"], "address", 1, 255);
        $city = $this->find_city($query["city_id"]);
        return $this->nominatim->geocode($query["address"], $city["name"]);
    }

    // Filter bar of the apartments page. Every filter is optional; an empty one ("") is not used.
    public function search($filters)
    {
        $filters = $this->clean($filters, ["city_id", "min_price", "max_price", "rooms", "status", "sort"]);

        if (isset($filters["city_id"])) {
            Validator::integer($filters["city_id"], "city_id", 1, PHP_INT_MAX);
        }
        foreach (["min_price", "max_price"] as $field) {
            if (isset($filters[$field])) {
                Validator::number($filters[$field], $field, 0, 9999999999.99);
            }
        }
        if (isset($filters["rooms"])) {
            Validator::integer($filters["rooms"], "rooms", 1, 20);
        }
        if (isset($filters["status"])) {
            Validator::in_list($filters["status"], "status", self::STATUSES);
        }
        if (isset($filters["sort"])) {
            Validator::in_list($filters["sort"], "sort", array_keys(ApartmentDao::SORTS));
        }
        return $this->dao->search($filters);
    }

    // Home page: the newest available apartments
    public function get_featured($limit = 3)
    {
        Validator::integer($limit, "limit", 1, 12);
        return $this->dao->get_featured((int) $limit);
    }

    protected function validate($apartment, $id = null)
    {
        Validator::required($apartment, ["title", "price", "area_m2", "rooms", "address", "city_id"]);
        Validator::length($apartment["title"], "title", 1, 150);
        Validator::number($apartment["price"], "price", 0.01, 9999999999.99);    // DECIMAL(12, 2)
        Validator::number($apartment["area_m2"], "area_m2", 0.01, 99999.99);     // DECIMAL(7, 2)
        Validator::integer($apartment["rooms"], "rooms", 1, 20);
        if (isset($apartment["floor"])) {
            Validator::integer($apartment["floor"], "floor", -2, 100);
        }
        if (isset($apartment["year_built"])) {
            Validator::integer($apartment["year_built"], "year_built", 1900, (int) date("Y") + 5);
        }
        Validator::length($apartment["address"], "address", 1, 255);
        if (isset($apartment["status"])) {
            Validator::in_list($apartment["status"], "status", self::STATUSES);
        }
        if (isset($apartment["description"])) {
            Validator::length($apartment["description"], "description", 1, 5000);
        }

        $this->find_city($apartment["city_id"]);
    }

    protected function before_save($data, $existing = null)
    {
        // An empty status means "not given": a new apartment gets the database default 'available'
        if (array_key_exists("status", $data) && $data["status"] === null) {
            unset($data["status"]);
        }

        // Look up the coordinates for a new apartment, or when its address or city changes
        // (the old coordinates would point to the old address)
        $moved = $existing !== null && (
            (isset($data["address"]) && $data["address"] !== $existing["address"])
            || (isset($data["city_id"]) && (int) $data["city_id"] !== $existing["city_id"]));
        if ($existing === null || $moved) {
            $address = $data["address"] ?? $existing["address"];
            $city_id = $data["city_id"] ?? $existing["city_id"];
            [$data["latitude"], $data["longitude"]] = $this->coordinates_of($address, $city_id);
        }
        return $data;
    }

    // [latitude, longitude], or [null, null] when Nominatim finds nothing or is down.
    // The apartment is saved anyway (without a map); the failure is already in the error log.
    private function coordinates_of($address, $city_id)
    {
        $city = $this->city_dao->get_by_id($city_id);
        try {
            $location = $this->nominatim->geocode($address, $city["name"]);
            return [$location["latitude"], $location["longitude"]];
        } catch (NotFoundException | ExternalServiceException $e) {
            return [null, null];
        }
    }

    // city_id must be a whole number of an existing city (400 otherwise: it is input, not the URL)
    private function find_city($city_id)
    {
        Validator::integer($city_id, "city_id", 1, PHP_INT_MAX);
        $city = $this->city_dao->get_by_id($city_id);
        if ($city === null) {
            throw new ValidationException("This city doesn't exist.");
        }
        return $city;
    }
}
