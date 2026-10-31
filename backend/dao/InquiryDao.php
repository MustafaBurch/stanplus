<?php
require_once __DIR__ . '/BaseDao.php';

class InquiryDao extends BaseDao
{
    // Inquiry + who sent it + which apartment (and its city) in one query
    private const SELECT = "
        SELECT q.*, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email AS user_email,
               a.title AS apartment_title, c.name AS city_name
        FROM inquiries q
        JOIN users u ON u.id = q.user_id
        JOIN apartments a ON a.id = q.apartment_id
        JOIN cities c ON c.id = a.city_id";

    public function __construct()
    {
        parent::__construct("inquiries", ["user_id", "apartment_id", "message", "admin_reply", "status"]);
    }

    // Overrides: add the user and apartment names; newest first
    public function get_all()
    {
        return $this->query(self::SELECT . " ORDER BY q.created_at DESC");
    }

    public function get_by_id($id)
    {
        return $this->query_unique(self::SELECT . " WHERE q.id = :id", ["id" => $id]);
    }

    // "My inquiries" page
    public function get_by_user($user_id)
    {
        return $this->query(self::SELECT . " WHERE q.user_id = :user_id ORDER BY q.created_at DESC", ["user_id" => $user_id]);
    }

    // Admin reply modal: saves the answer and the new status
    public function reply($id, $admin_reply, $status = "answered")
    {
        return $this->update(["admin_reply" => $admin_reply, "status" => $status], $id);
    }

    // Admin dashboard: e.g. the number of "new" inquiries
    public function count_by_status($status)
    {
        return (int) $this->query_unique(
            "SELECT COUNT(*) AS total FROM inquiries WHERE status = :status",
            ["status" => $status]
        )["total"];
    }
}
