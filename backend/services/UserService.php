<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/UserDao.php';

class UserService extends BaseService
{
    // "password" is plain text from the client; it is never saved, only its hash (before_save)
    protected $create_fields = ["first_name", "last_name", "email", "password", "phone", "role"];
    protected $update_fields = ["first_name", "last_name", "email", "password", "phone", "role"];

    public function __construct($dao = new UserDao())
    {
        parent::__construct($dao, "User");
    }

    // The company always keeps at least one admin
    public function update($id, $data)
    {
        $user = $this->get_by_id($id);
        $new_role = $this->clean($data, ["role"])["role"] ?? null;   // cleaned, so " user " counts as "user"
        if ($user["role"] === "admin" && $new_role === "user" && $this->dao->count_by_role("admin") <= 1) {
            throw new ValidationException("The last admin can't be changed to a user.");
        }
        return parent::update($id, $data);
    }

    // "My profile": a user changes their own data, but never their role or password here
    public function update_profile($id, $data)
    {
        return $this->update($id, $this->clean($data, ["first_name", "last_name", "email", "phone"]));
    }

    // "Change password": the current password must be right before a new one is saved
    public function change_password($id, $data)
    {
        $user = $this->get_by_id($id);
        $data = $this->clean($data, ["current_password", "new_password"]);
        Validator::required($data, ["current_password", "new_password"]);
        // get_by_email() is the one method that returns the hash
        $hash = $this->dao->get_by_email($user["email"])["password_hash"];
        if (!password_verify($data["current_password"], $hash)) {
            throw new ValidationException("The current password is not correct.");
        }
        $this->update($id, ["password" => $data["new_password"]]);   // validated (8–72) and hashed as always
    }

    public function delete($id)
    {
        $user = $this->get_by_id($id);
        if ($user["role"] === "admin" && $this->dao->count_by_role("admin") <= 1) {
            throw new ValidationException("The last admin can't be deleted.");
        }
        parent::delete($id);
    }

    protected function validate($user, $id = null)
    {
        Validator::required($user, ["first_name", "last_name", "email"]);
        Validator::length($user["first_name"], "first_name", 1, 50);
        Validator::length($user["last_name"], "last_name", 1, 50);
        Validator::length($user["email"], "email", 1, 100);
        Validator::email($user["email"]);

        // One account per email; the database compares without case ("Amra@..." = "amra@...")
        $same_email = $this->dao->get_by_email($user["email"]);
        if ($same_email !== null && $same_email["id"] !== (int) $id) {
            throw new ValidationException("This email is already used.");
        }

        if ($id === null) {
            Validator::required($user, ["password"]);   // a new account needs a password
        }
        if (isset($user["password"])) {
            Validator::length($user["password"], "password", 8, 72);   // bcrypt uses at most 72 bytes
        }
        if (isset($user["phone"])) {
            Validator::length($user["phone"], "phone", 1, 30);
        }
        if (isset($user["role"])) {
            Validator::in_list($user["role"], "role", ["admin", "user"]);
        }
    }

    protected function before_save($data, $existing = null)
    {
        if (isset($data["email"])) {
            $data["email"] = strtolower($data["email"]);
        }
        if (isset($data["password"])) {
            $data["password_hash"] = password_hash($data["password"], PASSWORD_DEFAULT);
        }
        unset($data["password"]);   // not a column; only the hash is saved

        // An empty role means "not given": the database default ('user') applies
        if (array_key_exists("role", $data) && $data["role"] === null) {
            unset($data["role"]);
        }
        return $data;
    }
}
