<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/InquiryDao.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../dao/ApartmentDao.php';

class InquiryService extends BaseService
{
    // user_id, status and admin_reply are not here: user_id comes from the token (add_for_user),
    // a new inquiry is always 'new', and only reply() answers it
    protected $create_fields = ["apartment_id", "message"];
    protected $update_fields = ["message"];
    private $user_dao;
    private $apartment_dao;

    public function __construct($dao = new InquiryDao(), $user_dao = new UserDao(), $apartment_dao = new ApartmentDao())
    {
        parent::__construct($dao, "Inquiry");
        $this->user_dao = $user_dao;
        $this->apartment_dao = $apartment_dao;
    }

    // All inquiries (admin page), or the inquiries of one user ("My inquiries")
    public function get_all($user_id = null)
    {
        if ($user_id === null || $user_id === "") {
            return $this->dao->get_all();
        }
        Validator::integer($user_id, "user_id", 1, PHP_INT_MAX);
        return $this->dao->get_by_user($user_id);
    }

    // ===== For the routes: the logged-in user ($user from the token) only works with their own inquiries =====

    // A user always gets their own list (another user_id is ignored); an admin all, or one user's
    public function get_all_for_user($user, $user_id = null)
    {
        if ($user["role"] !== "admin") {
            $user_id = $user["id"];
        }
        return $this->get_all($user_id);
    }

    public function get_by_id_for_user($id, $user)
    {
        $inquiry = $this->get_by_id($id);   // 404 first
        $this->check_owner($inquiry, $user);   // then 403
        return $inquiry;
    }

    // The sender is always the logged-in user, whatever user_id the request contains
    public function add_for_user($data, $user)
    {
        return $this->add($data, ["user_id" => $user["id"]]);
    }

    public function update_for_user($id, $data, $user)
    {
        $this->get_by_id_for_user($id, $user);
        return $this->update($id, $data);
    }

    // A user deletes their inquiry only until the company answers it; an admin may delete any
    public function delete_for_user($id, $user)
    {
        $inquiry = $this->get_by_id_for_user($id, $user);
        if ($user["role"] !== "admin" && $inquiry["status"] !== "new") {
            throw new ValidationException("Only a new inquiry can be deleted.");
        }
        $this->delete($id);
    }

    // The question can be changed only until the company answers it
    public function update($id, $data)
    {
        if ($this->get_by_id($id)["status"] !== "new") {
            throw new ValidationException("Only a new inquiry can be edited.");
        }
        return parent::update($id, $data);
    }

    // The company's answer: ["admin_reply" => "...", "status" => "answered" or "closed"]
    public function reply($id, $data)
    {
        $this->get_by_id($id);   // 404 if it doesn't exist
        $data = $this->clean($data, ["admin_reply", "status"]);
        Validator::required($data, ["admin_reply"]);
        Validator::length($data["admin_reply"], "admin_reply", 1, 2000);
        $status = $data["status"] ?? "answered";
        Validator::in_list($status, "status", ["answered", "closed"]);

        $this->dao->reply($id, $data["admin_reply"], $status);
        return $this->get_by_id($id);
    }

    protected function validate($inquiry, $id = null)
    {
        Validator::required($inquiry, ["user_id", "apartment_id", "message"]);
        Validator::integer($inquiry["user_id"], "user_id", 1, PHP_INT_MAX);
        Validator::integer($inquiry["apartment_id"], "apartment_id", 1, PHP_INT_MAX);
        if ($this->user_dao->get_by_id($inquiry["user_id"]) === null) {
            throw new ValidationException("This user doesn't exist.");
        }
        $apartment = $this->apartment_dao->get_by_id($inquiry["apartment_id"]);
        if ($apartment === null) {
            throw new ValidationException("This apartment doesn't exist.");
        }
        // Nobody can ask about an apartment that is already sold
        if ($id === null && $apartment["status"] === "sold") {
            throw new ValidationException("This apartment has already been sold.");
        }
        Validator::length($inquiry["message"], "message", 10, 2000);
    }
}
