<?php
require_once __DIR__ . '/BaseDao.php';

class UserDao extends BaseDao
{
    // Every column except password_hash, so the hash never leaves the database by accident
    private const PUBLIC_COLUMNS = "id, first_name, last_name, email, phone, role, created_at";

    public function __construct()
    {
        parent::__construct("users", ["first_name", "last_name", "email", "password_hash", "phone", "role"]);
    }

    // Overrides: the same as in BaseDao, but without password_hash
    public function get_all()
    {
        return $this->query("SELECT " . self::PUBLIC_COLUMNS . " FROM users ORDER BY id");
    }

    public function get_by_id($id)
    {
        return $this->query_unique("SELECT " . self::PUBLIC_COLUMNS . " FROM users WHERE id = :id", ["id" => $id]);
    }

    // add() returns the saved entity; remove the hash from it
    public function add($entity)
    {
        $user = parent::add($entity);
        unset($user["password_hash"]);
        return $user;
    }

    // How many accounts have this role (the last admin can't be removed)
    public function count_by_role($role)
    {
        return (int) $this->query_unique("SELECT COUNT(*) AS total FROM users WHERE role = :role", ["role" => $role])["total"];
    }

    // Only for login: the one method that returns password_hash
    public function get_by_email($email)
    {
        return $this->query_unique("SELECT * FROM users WHERE email = :email", ["email" => $email]);
    }
}
