<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/FavoriteDao.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../dao/ApartmentDao.php';

// A favorite only says "this user saved this apartment": there is nothing to edit,
// so it can be added and deleted, but not updated (and there is no PUT route).
class FavoriteService extends BaseService
{
    protected $create_fields = ["apartment_id"];   // user_id comes from the token (add_for_user)
    protected $update_fields = [];
    private $user_dao;
    private $apartment_dao;

    public function __construct($dao = new FavoriteDao(), $user_dao = new UserDao(), $apartment_dao = new ApartmentDao())
    {
        parent::__construct($dao, "Favorite");
        $this->user_dao = $user_dao;
        $this->apartment_dao = $apartment_dao;
    }

    // All favorites, or the saved apartments of one user ("My favorites" page)
    public function get_all($user_id = null)
    {
        if ($user_id === null || $user_id === "") {
            return $this->dao->get_all();
        }
        Validator::integer($user_id, "user_id", 1, PHP_INT_MAX);
        return $this->dao->get_by_user($user_id);
    }

    // ===== For the routes: the logged-in user ($user from the token) only works with their own favorites =====

    // A user always gets their own saved apartments (another user_id is ignored); an admin all, or one user's
    public function get_all_for_user($user, $user_id = null)
    {
        if ($user["role"] !== "admin") {
            $user_id = $user["id"];
        }
        return $this->get_all($user_id);
    }

    public function get_by_id_for_user($id, $user)
    {
        $favorite = $this->get_by_id($id);   // 404 first
        $this->check_owner($favorite, $user);   // then 403
        return $favorite;
    }

    public function add_for_user($data, $user)
    {
        return $this->add($data, ["user_id" => $user["id"]]);
    }

    public function delete_for_user($id, $user)
    {
        $this->get_by_id_for_user($id, $user);
        $this->delete($id);
    }

    protected function validate($favorite, $id = null)
    {
        Validator::required($favorite, ["user_id", "apartment_id"]);
        Validator::integer($favorite["user_id"], "user_id", 1, PHP_INT_MAX);
        Validator::integer($favorite["apartment_id"], "apartment_id", 1, PHP_INT_MAX);
        if ($this->user_dao->get_by_id($favorite["user_id"]) === null) {
            throw new ValidationException("This user doesn't exist.");
        }
        if ($this->apartment_dao->get_by_id($favorite["apartment_id"]) === null) {
            throw new ValidationException("This apartment doesn't exist.");
        }
        // A friendly 400 before the UNIQUE constraint in the database would refuse it (500)
        if ($this->dao->exists($favorite["user_id"], $favorite["apartment_id"])) {
            throw new ValidationException("This apartment is already in the favorites.");
        }
    }
}
