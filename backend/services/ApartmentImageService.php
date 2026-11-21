<?php
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/ApartmentImageDao.php';
require_once __DIR__ . '/../dao/ApartmentDao.php';

class ApartmentImageService extends BaseService
{
    // is_primary is not in these lists: the first image becomes the main image,
    // after that only set_primary() changes it
    protected $create_fields = ["apartment_id", "image_url"];
    protected $update_fields = ["image_url"];
    private $apartment_dao;

    public function __construct($dao = new ApartmentImageDao(), $apartment_dao = new ApartmentDao())
    {
        parent::__construct($dao, "Apartment image");
        $this->apartment_dao = $apartment_dao;
    }

    // All images, or the gallery of one apartment (main image first)
    public function get_all($apartment_id = null)
    {
        if ($apartment_id === null || $apartment_id === "") {
            return $this->dao->get_all();
        }
        Validator::integer($apartment_id, "apartment_id", 1, PHP_INT_MAX);
        return $this->dao->get_by_apartment($apartment_id);
    }

    // Makes this image the main image of its apartment (the DAO does it in one transaction)
    public function set_primary($id)
    {
        $image = $this->get_by_id($id);   // 404 if it doesn't exist
        $this->dao->set_primary($image["apartment_id"], $id);
        return $this->get_by_id($id);
    }

    protected function validate($image, $id = null)
    {
        Validator::required($image, ["apartment_id", "image_url"]);
        Validator::integer($image["apartment_id"], "apartment_id", 1, PHP_INT_MAX);
        if ($this->apartment_dao->get_by_id($image["apartment_id"]) === null) {
            throw new ValidationException("This apartment doesn't exist.");
        }

        // A web address or a path in the frontend that ends in .jpg, .jpeg, .png or .webp
        Validator::length($image["image_url"], "image_url", 1, 255);
        if (!preg_match('#^(https?://\S+|[\w./-]+)\.(jpe?g|png|webp)$#i', $image["image_url"])) {
            throw new ValidationException("Field 'image_url' must be a .jpg, .png or .webp web address or path.");
        }
    }

    protected function before_save($data, $existing = null)
    {
        // A new image is the main image only if its apartment has no images yet
        if ($existing === null) {
            $data["is_primary"] = count($this->dao->get_by_apartment($data["apartment_id"])) === 0 ? 1 : 0;
        }
        return $data;
    }
}
