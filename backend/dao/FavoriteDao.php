<?php
require_once __DIR__ . '/BaseDao.php';

class FavoriteDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct("favorites", ["user_id", "apartment_id"]);
    }

    // "My favorites" page: the saved apartments with city and main image.
    // "id" is the apartment id; the favorite's own id is "favorite_id".
    public function get_by_user($user_id)
    {
        return $this->query(
            "SELECT f.id AS favorite_id, f.created_at AS saved_at,
                    a.*, c.name AS city_name, i.image_url AS primary_image
             FROM favorites f
             JOIN apartments a ON a.id = f.apartment_id
             JOIN cities c ON c.id = a.city_id
             LEFT JOIN apartment_images i ON i.apartment_id = a.id AND i.is_primary = TRUE
             WHERE f.user_id = :user_id
             ORDER BY f.created_at DESC",
            ["user_id" => $user_id]
        );
    }

    // Is the heart button on the apartment page already "saved"?
    public function exists($user_id, $apartment_id)
    {
        return $this->query_unique(
            "SELECT id FROM favorites WHERE user_id = :user_id AND apartment_id = :apartment_id",
            ["user_id" => $user_id, "apartment_id" => $apartment_id]
        ) !== null;
    }

    // "Remove from favorites": the page knows the apartment, not the favorite id
    public function delete_by_user_and_apartment($user_id, $apartment_id)
    {
        return $this->execute(
            "DELETE FROM favorites WHERE user_id = :user_id AND apartment_id = :apartment_id",
            ["user_id" => $user_id, "apartment_id" => $apartment_id]
        );
    }
}
