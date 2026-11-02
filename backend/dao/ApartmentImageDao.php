<?php
require_once __DIR__ . '/BaseDao.php';

class ApartmentImageDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct("apartment_images", ["apartment_id", "image_url", "is_primary"]);
    }

    // Gallery of one apartment, main image first
    public function get_by_apartment($apartment_id)
    {
        return $this->query(
            "SELECT * FROM apartment_images WHERE apartment_id = :apartment_id ORDER BY is_primary DESC, id",
            ["apartment_id" => $apartment_id]
        );
    }

    // Makes one image the main image of its apartment.
    // Two UPDATEs that belong together run in one transaction: both are saved or neither.
    // Returns false if the image doesn't belong to that apartment.
    public function set_primary($apartment_id, $image_id)
    {
        $this->begin_transaction();
        try {
            $this->execute(
                "UPDATE apartment_images SET is_primary = FALSE WHERE apartment_id = :apartment_id",
                ["apartment_id" => $apartment_id]
            );
            $changed = $this->execute(
                "UPDATE apartment_images SET is_primary = TRUE WHERE id = :id AND apartment_id = :apartment_id",
                ["id" => $image_id, "apartment_id" => $apartment_id]
            );

            if ($changed === 0) {   // wrong image: undo the first UPDATE as well
                $this->rollback();
                return false;
            }
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
}
