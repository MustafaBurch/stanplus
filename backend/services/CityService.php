<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/CityDao.php';
require_once __DIR__ . '/../dao/ApartmentDao.php';

class CityService extends BaseService
{
    protected $create_fields = ["name", "postal_code", "region"];
    protected $update_fields = ["name", "postal_code", "region"];
    private $apartment_dao;

    public function __construct($dao = new CityDao(), $apartment_dao = new ApartmentDao())
    {
        parent::__construct($dao, "City");
        $this->apartment_dao = $apartment_dao;
    }

    // Admin cities table: every city with the number of its apartments
    public function get_all()
    {
        return $this->dao->get_all_with_apartment_count();
    }

    // A city that still has apartments can't be deleted (the database would refuse it too)
    public function delete($id)
    {
        if ($this->apartment_dao->count_by_city($id) > 0) {
            throw new ValidationException("This city still has apartments and can't be deleted.");
        }
        parent::delete($id);
    }

    protected function validate($city, $id = null)
    {
        Validator::required($city, ["name"]);
        Validator::length($city["name"], "name", 1, 100);

        // Unique name; on update the city may keep its own name
        $same_name = $this->dao->get_by_name($city["name"]);
        if ($same_name !== null && $same_name["id"] !== (int) $id) {
            throw new ValidationException("A city with this name already exists.");
        }

        if (isset($city["postal_code"])) {
            Validator::length($city["postal_code"], "postal_code", 5, 5);   // also refuses a list or an object
            if (!preg_match('/^\d{5}$/', (string) $city["postal_code"])) {
                throw new ValidationException("Field 'postal_code' must be exactly 5 digits.");
            }
        }
        if (isset($city["region"])) {
            Validator::length($city["region"], "region", 1, 100);
        }
    }
}
